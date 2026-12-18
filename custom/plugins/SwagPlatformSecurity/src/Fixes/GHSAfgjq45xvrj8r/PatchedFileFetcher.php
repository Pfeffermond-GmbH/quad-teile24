<?php declare(strict_types=1);

namespace Swag\Security\Fixes\GHSAfgjq45xvrj8r;

use Shopware\Core\Content\Media\File\FileFetcher;
use Shopware\Core\Content\Media\File\FileInfoHelper;
use Shopware\Core\Content\Media\File\FileService;
use Shopware\Core\Content\Media\File\FileUrlValidatorInterface;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Content\Media\MediaException;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Util\Hasher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * @internal
 *
 * Patches GHSA-fgjq-45xv-rj8r for the download path: fetches through the pinning client instead of `fopen`.
 *
 * Declares no constructor on purpose, so it inherits whichever one core ships and its own dependencies
 * arrive through {@see configureRebindingFix()}. Appending constructor arguments is what broke
 * GHSA-gq96-5pfx-f4vc on 6.7 releases before 6.7.9.0.
 */
#[Package('discovery')]
class PatchedFileFetcher extends FileFetcher
{
    private ?HttpClientInterface $pinningClient = null;

    private ?FileService $mediaFileService = null;

    private ?FileUrlValidatorInterface $urlValidator = null;

    private bool $urlUploadEnabled = true;

    private bool $urlValidationEnabled = true;

    private int $urlUploadMaxSize = 0;

    public function configureRebindingFix(
        HttpClientInterface $pinningClient,
        ?FileService $fileService,
        FileUrlValidatorInterface $urlValidator,
        bool $urlUploadEnabled,
        bool $urlValidationEnabled,
        int $urlUploadMaxSize
    ): void {
        $this->pinningClient = $pinningClient;
        $this->mediaFileService = $fileService;
        $this->urlValidator = $urlValidator;
        $this->urlUploadEnabled = $urlUploadEnabled;
        $this->urlValidationEnabled = $urlValidationEnabled;
        $this->urlUploadMaxSize = $urlUploadMaxSize;
    }

    public function fetchFromURL(string $url, string $fileName, ?string $fileExtension = null): MediaFile
    {
        if (!$this->urlUploadEnabled) {
            throw MediaException::disableUrlUploadFeature();
        }

        if ($this->mediaFileService !== null && !$this->mediaFileService->isUrl($url)) {
            throw MediaException::invalidUrl($url);
        }

        if ($this->urlValidationEnabled && $this->urlValidator !== null && !$this->urlValidator->isValid($url)) {
            throw MediaException::illegalUrl($url);
        }

        $writtenBytes = $this->downloadPinned($url, $fileName);

        if ($writtenBytes === 0) {
            // MediaException::emptyFile() only exists from 6.7.10 on
            throw method_exists(MediaException::class, 'emptyFile')
                ? MediaException::emptyFile()
                : MediaException::cannotOpenSourceStreamToRead($url);
        }

        $mimeType = FileInfoHelper::getMimeType($fileName, $fileExtension);
        $fileExtension = $fileExtension ?: FileInfoHelper::getExtension($mimeType);

        return new MediaFile(
            $fileName,
            $mimeType,
            $fileExtension,
            $writtenBytes,
            Hasher::hashFile($fileName, 'md5')
        );
    }

    public function fetchFileFromURL(Request $request, string $fileName): MediaFile
    {
        $url = (string) $request->request->get('url');
        if ($url === '') {
            throw MediaException::missingUrlParameter();
        }

        return $this->fetchFromURL($url, $fileName, (string) $request->query->get('extension'));
    }

    /**
     * @throws MediaException
     */
    private function downloadPinned(string $url, string $fileName): int
    {
        \assert($this->pinningClient !== null);

        $destStream = @fopen($fileName, 'w');
        if ($destStream === false) {
            throw MediaException::cannotOpenSourceStreamToWrite($fileName);
        }

        $writtenBytes = 0;

        try {
            $response = $this->pinningClient->request('GET', $url, [
                'max_redirects' => 0,
                'headers' => ['User-Agent' => 'Shopware Remote File Fetcher'],
            ]);

            foreach ($this->pinningClient->stream($response) as $chunk) {
                $content = $chunk->getContent();
                if ($content === '') {
                    continue;
                }

                $bytes = @fwrite($destStream, $content);
                if ($bytes === false) {
                    throw MediaException::cannotCopyMedia();
                }
                $writtenBytes += $bytes;

                if ($this->urlUploadMaxSize > 0 && $writtenBytes >= $this->urlUploadMaxSize) {
                    throw MediaException::fileSizeLimitExceeded();
                }
            }
        } catch (HttpClientExceptionInterface) {
            throw MediaException::cannotOpenSourceStreamToRead($url);
        } finally {
            fclose($destStream);
        }

        return $writtenBytes;
    }
}

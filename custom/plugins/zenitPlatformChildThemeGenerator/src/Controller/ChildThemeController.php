<?php declare(strict_types=1);

namespace zenit\PlatformChildThemeGenerator\Controller;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Log\Package;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
#[Package('administration')]
class ChildThemeController
{
    private string $projectDir;

    private EntityRepository $themeRepository;

    private EntityRepository $pluginRepository;

    private string $themeName;

    private string $themeNameLower;

    private string $childThemeName;

    private string $childThemeNameLower;

    private string $childThemeNameValid;

    private string $childThemeNameTrimmed;

    private string $childThemeAuthor;

    public function __construct(
        string $projectDir,
        EntityRepository $pluginRepository,
        EntityRepository $themeRepository
    ) {
        $this->projectDir = $projectDir;
        $this->pluginRepository = $pluginRepository;
        $this->themeRepository = $themeRepository;
    }

    #[Route(path: '/api/zen/childtheme/generate', name: 'api.zen.childtheme.generate', methods: ['POST'])]
    public function generateChildTheme(Request $request, Context $context): JsonResponse
    {
        $themeId = $request->get('themeId');
        $this->childThemeName = $request->get('childThemeName');

        /*
         * replace spaces with hyphens
         * regex to insert the additional hyphens correctly
         */
        $this->childThemeNameValid = str_replace(' ', '-', $this->childThemeName);
        $this->childThemeNameValid = preg_replace('/(?<!^|-)([A-Z])/', '-$1', $this->childThemeNameValid);

        $this->childThemeNameLower = strtolower($this->childThemeNameValid);
        $this->childThemeNameTrimmed = ucfirst(str_replace(' ', '', $this->childThemeName));
        $this->childThemeAuthor = str_replace('"', '\'', $request->get('childThemeAuthor'));

        $criteria = new Criteria([$themeId]);
        $parentTheme = $this->themeRepository->search($criteria, $context)->getElements()[$themeId];

        $themeTechnicalName = $parentTheme->getTechnicalName();
        $this->themeName = explode('zenitPlatform', $themeTechnicalName)[1];
        $this->themeNameLower = strtolower($this->themeName);
        $pluginPath = $this->projectDir . \DIRECTORY_SEPARATOR . 'custom' . \DIRECTORY_SEPARATOR . 'plugins';
        $generatorPluginPath = $this->getPluginPath($context);
        $childThemeSkeletonPath = $generatorPluginPath . 'src' . \DIRECTORY_SEPARATOR . 'Resources' . \DIRECTORY_SEPARATOR . 'child-theme-skeleton' . \DIRECTORY_SEPARATOR . 'zenitCHILDTHEMENAMETRIMMED';

        if (is_dir($pluginPath . \DIRECTORY_SEPARATOR . $this->childThemeNameTrimmed)) {
            return new JsonResponse(['error' => 'childThemeAlreadyExists']);
        }

        try {
            $this->deployFolder($this->projectDir . \DIRECTORY_SEPARATOR . $childThemeSkeletonPath, $pluginPath . \DIRECTORY_SEPARATOR . 'zenitCHILDTHEMENAMETRIMMED');
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'somethingWentWrong']);
        }

        $this->rename($pluginPath . \DIRECTORY_SEPARATOR . 'zenitCHILDTHEMENAMETRIMMED');

        return new JsonResponse([]);
    }

    private function deployFolder($src, $dst): void
    {
        if (!file_exists($dst)) {
            mkdir($dst, 0755, true);
        }

        $dir = opendir($src);

        while (false !== ($file = readdir($dir))) {
            if (($file !== '.') && ($file !== '..')) {
                $srcFilePath = $src . \DIRECTORY_SEPARATOR . $file;
                $dstFilePath = $dst . \DIRECTORY_SEPARATOR . $file;

                if (is_dir($srcFilePath)) {
                    $this->deployFolder($srcFilePath, $dstFilePath);
                } else {
                    copy($srcFilePath, $dstFilePath);
                }
            }
        }

        // Ordner schließen
        closedir($dir);
    }

    private function rename($directory): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir() && $item->getFilename() === 'config') {
                $pluginPNGFile = $this->themeNameLower . '.png';
                $previewPNGFile = $this->themeNameLower . '-preview.png';
                $pluginPNGPath = $item->getPathname() . \DIRECTORY_SEPARATOR . $pluginPNGFile;
                $previewPNGPath = $item->getPathname() . \DIRECTORY_SEPARATOR . $previewPNGFile;

                if (file_exists($pluginPNGPath)) {
                    rename($pluginPNGPath, $item->getPathname() . \DIRECTORY_SEPARATOR . 'plugin.png');
                }

                if (file_exists($previewPNGPath)) {
                    rename($previewPNGPath, $item->getPathname() . \DIRECTORY_SEPARATOR . 'preview.png');
                }

                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($item->getPathname()), \RecursiveDirectoryIterator::SKIP_DOTS) as $file) {
                    if ($file->isFile()) {
                        $fileName = $file->getFilename();

                        if (strtolower(pathinfo($fileName, \PATHINFO_EXTENSION)) === 'png' && !\in_array($fileName, ['plugin.png', 'preview.png'], true)) {
                            unlink($file->getPathname());
                        }
                    }
                }
            }

            if (!$item->isDir()) {
                $this->replaceInFile($item);
            }
            $this->renameItem($item);
        }

        $newDirectoryName = str_replace(
            ['CHILDTHEMENAMETRIMMED'],
            [$this->childThemeNameTrimmed],
            basename($directory)
        );

        $newDirectoryPath = \dirname($directory) . \DIRECTORY_SEPARATOR . $newDirectoryName;
        rename($directory, $newDirectoryPath);
    }

    private function renameItem($item): void
    {
        $originalName = $item->getFilename();

        $newName = str_replace(
            ['CHILDTHEMENAMELOWER',
                'CHILDTHEMENAMETRIMMED',
                'CHILDTHEMENAME',
                'THEMENAMELOWER',
                'THEMENAME'],
            [$this->childThemeNameLower,
                $this->childThemeNameTrimmed,
                $this->childThemeName,
                $this->themeNameLower,
                $this->themeName],
            $originalName
        );

        if ($originalName !== $newName) {
            $newPath = $item->getPath() . \DIRECTORY_SEPARATOR . $newName;
            rename($item->getPathname(), $newPath);
        }
    }

    private function replaceInFile($file): void
    {
        $content = file_get_contents($file->getPathname());

        $newContent = str_replace(
            ['CHILDTHEMENAMELOWER',
                'CHILDTHEMENAMETRIMMED',
                'CHILDTHEMENAME',
                'THEMENAMELOWER',
                'THEMENAME',
                'CHILDTHEMEAUTHOR'],
            [$this->childThemeNameLower,
                $this->childThemeNameTrimmed,
                $this->childThemeName,
                $this->themeNameLower,
                $this->themeName,
                $this->childThemeAuthor],
            $content
        );

        if ($content !== $newContent) {
            file_put_contents($file->getPathname(), $newContent);
        }
    }

    private function getPluginPath(Context $context): string
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('name', 'zenitPlatformChildThemeGenerator'));
        $plugin = $this->pluginRepository->search($criteria, $context)->getEntities()->first();

        return $plugin->getPath();
    }
}

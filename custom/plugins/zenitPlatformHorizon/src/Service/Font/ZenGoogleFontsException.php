<?php declare(strict_types=1);

namespace zenit\PlatformHorizon\Service\Font;

use Shopware\Core\Framework\HttpException;
use Symfony\Component\HttpFoundation\Response;

class ZenGoogleFontsException extends HttpException
{
    final public const NOT_REACHABLE = 'ZEN_FONT__GOOGLE_NOT_REACHABLE';
    final public const FAMILY_NOT_FOUND = 'ZEN_FONT__GOOGLE_FAMILY_NOT_FOUND';
    final public const FONT_EXISTS = 'ZEN_FONT__FONT_EXISTS';
    final public const INVALID_NAME = 'ZEN_FONT__INVALID_NAME';

    public static function notReachable(string $message): self
    {
        return new self(Response::HTTP_BAD_GATEWAY, self::NOT_REACHABLE, 'Google Fonts could not be reached: {{ message }}', ['message' => $message]);
    }

    public static function familyNotFound(string $family): self
    {
        return new self(Response::HTTP_NOT_FOUND, self::FAMILY_NOT_FOUND, 'The font "{{ family }}" was not found on Google Fonts.', ['family' => $family]);
    }

    public static function fontExists(string $family): self
    {
        return new self(Response::HTTP_CONFLICT, self::FONT_EXISTS, 'The media folder "Fonts/{{ family }}" already exists.', ['family' => $family]);
    }

    public static function invalidName(): self
    {
        return new self(Response::HTTP_BAD_REQUEST, self::INVALID_NAME, 'The font name must not be empty.');
    }
}

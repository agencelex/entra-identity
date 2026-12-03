<?php declare(strict_types=1);

/*
 * This file is part of the "tmf_distribution" for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace Lex\Entra\Identity;

/**
 * @internal
 */
final class Extension {
    public const KEY = 'lex_entra_identity';

    public const LOGIN_PROVIDER = '1768684919';

    public const DEFAULT_TYPO3_LOGIN_PROVIDER = '1433416747';

    public const OAUTH_PROVIDER_ID = 'microsoft';

    public const BE_COOLDOWN_COOKIE_NAME = 'lex_entra_identity_be_cooldown';


    public static function extensionKeyCamelCase() : string
    {
        // return GeneralUtility::underscoredToUpperCamelCase(self::KEY);
        return join('', array_map('ucfirst', explode('_', Extension::KEY)));
    }

    public static function extensionKeyLowerCamelCase() : string
    {
        return lcfirst(Extension::extensionKeyCamelCase());
    }

    public static function extensionKeyLowerCase() : string
    {
        return strtolower(Extension::extensionKeyLowerCamelCase());
    }

    public static function extensionKeySlugified() : string
    {
        return str_replace('_', '-', Extension::KEY);
    }
}

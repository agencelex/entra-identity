<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Form\Element\UserSettings;

use Lex\Entra\Identity\UserSettings\Renderer\EntraStatusRenderer;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * TYPO3 v14+ FormEngine element rendering the Microsoft Entra status box in the backend user settings.
 *
 * Replaces the legacy `'type' => 'user', 'userFunc' => EntraStatusRenderer::class . '->render'`
 * user settings field, which is no longer rendered since the user settings module uses FormEngine.
 */
final class EntraStatusElement extends AbstractFormElement
{
    public const string RENDER_TYPE = 'lexEntraIdentityUserSettingsStatus';

    public function render(): array
    {
        $result = $this->initializeResultArray();

        $config = $this->data['parameterArray']['fieldConf']['config'] ?? [];
        $html = GeneralUtility::makeInstance(EntraStatusRenderer::class)->render($config);

        $result['html'] = $this->wrapWithFieldsetAndLegend($html);

        return $result;
    }
}

<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Form\Element\UserSettings;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * TYPO3 v14+ FormEngine element rendering a button in the backend user settings.
 *
 * The user settings module is rendered by FormEngine since TYPO3 v14, and the legacy
 * `'type' => 'button'` field (with `clickData` / `confirm` / `confirmData`) has no core
 * FormEngine element anymore. This element reproduces the legacy markup, so the
 * `setup-module.js` click delegation and the backend modal confirmation keep dispatching
 * the configured DOM events (e.g. `setup:lexEntraIdentity:link`).
 *
 * Supported field configuration:
 *
 *   'access' => 'admin',                       // optional, column level: render for admins only
 *   'config' => [
 *       'type' => 'button',                    // keeps the field out of the stored user settings
 *       'renderType' => ButtonElement::RENDER_TYPE,
 *       'buttonLabel' => 'LLL:...',
 *       'clickData' => ['eventName' => '...', 'payload' => '...'],      // plain click
 *       'confirm' => true,                                              // or confirmation modal
 *       'confirmData' => ['message' => 'LLL:...', 'eventName' => '...', 'payload' => '...'],
 *       'adminOnlyWhenUnlinkHiddenToNonAdmins' => true, // optional: admins only if the extension setting says so
 *   ]
 */
final class ButtonElement extends AbstractFormElement
{
    public const string RENDER_TYPE = 'lexEntraIdentityUserSettingsButton';

    public function render(): array
    {
        $result = $this->initializeResultArray();

        $fieldConf = $this->data['parameterArray']['fieldConf'] ?? [];
        $config = $fieldConf['config'] ?? [];

        if ($this->isAdminOnly($fieldConf) && !$this->getBackendUser()->isAdmin()) {
            return $result;
        }

        $languageService = $this->getLanguageService();
        $label = (string)($fieldConf['label'] ?? '');
        $buttonLabel = $languageService->sL((string)($config['buttonLabel'] ?? '')) ?: $label;

        $attributes = [
            'type' => 'button',
            'class' => 'btn btn-default',
        ];

        if (!empty($config['confirm'])) {
            $confirmData = $config['confirmData'] ?? [];
            $attributes['class'] .= ' t3js-modal-trigger';
            $attributes['data-severity'] = 'warning';
            $attributes['data-title'] = $label;
            $attributes['data-content'] = $languageService->sL((string)($confirmData['message'] ?? ''));
            if (isset($confirmData['eventName'])) {
                $attributes['data-event'] = 'confirm';
                $attributes['data-event-name'] = (string)$confirmData['eventName'];
                $attributes['data-event-payload'] = (string)($confirmData['payload'] ?? '');
            }
        } elseif (isset($config['clickData']['eventName'])) {
            $attributes['data-event'] = 'click';
            $attributes['data-event-name'] = (string)$config['clickData']['eventName'];
            $attributes['data-event-payload'] = (string)($config['clickData']['payload'] ?? '');
        }

        $html = '<div class="form-control-wrap">'
            . '<button ' . GeneralUtility::implodeAttributes($attributes, true) . '>'
            . htmlspecialchars($buttonLabel)
            . '</button>'
            . '</div>';

        $result['html'] = $this->wrapWithFieldsetAndLegend($html);

        return $result;
    }

    private function isAdminOnly(array $fieldConf): bool
    {
        if (($fieldConf['access'] ?? '') === 'admin') {
            return true;
        }
        if (!empty($fieldConf['config']['adminOnlyWhenUnlinkHiddenToNonAdmins'])) {
            return GeneralUtility::makeInstance(BackendExtensionSettings::class)->hideUnlinkButtonToNonAdmins();
        }
        return false;
    }
}

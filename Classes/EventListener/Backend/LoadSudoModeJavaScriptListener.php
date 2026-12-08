<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\Backend;

use Lex\Entra\Identity\Security\SudoMode\SudoModeAuthenticationService;
use TYPO3\CMS\Backend\Controller\Event\AfterBackendPageRenderEvent;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Page\PageRenderer;

#[AsEventListener(identifier: 'lex/entra-identity/sudo-ui')]
final readonly class LoadSudoModeJavaScriptListener
{
    public function __construct(private SudoModeAuthenticationService $sudo, private PageRenderer $page, private UriBuilder $uriBuilder) {}

    public function __invoke(AfterBackendPageRenderEvent $event): void
    {
        if (!$this->sudo->requiresMicrosoft()) {
            return;
        }

        $lang = $GLOBALS['LANG'] ?? null;
        if (!$lang instanceof LanguageService) {
            return;
        }

        $labels = [];
        foreach ([
             'verify',
             'pending',
             'denied',
             'popupBlocked',
             'explanation',
             'cancel',
             'cancelled',
             'expired',
             'verifying',
             'popupUnavailable'
         ] as $key) {
            $labels[$key] = $lang->sL(
                'LLL:EXT:lex_entra_identity/Resources/Private/Language/locallang_sudo.xlf:' . $key
            );
        }

        $this->page->addInlineSettingArray('LexEntraSudo', [
            'start' => (string)$this->uriBuilder->buildUriFromRoute('ajax_lex_entra_identity_sudo_start'),
            'finish' => (string)$this->uriBuilder->buildUriFromRoute('ajax_lex_entra_identity_sudo_finish'),
            'labels' => $labels,
        ]);

        $this->page->loadJavaScriptModule('@lex/lex-entra-identity/backend/security/sudo-mode.js');
    }
}

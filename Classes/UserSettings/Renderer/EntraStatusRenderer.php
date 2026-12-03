<?php declare(strict_types=1);

namespace Lex\Entra\Identity\UserSettings\Renderer;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;

#[Autoconfigure(public: true)]
final class EntraStatusRenderer
{
    public function __construct(
        protected readonly IconFactory $iconFactory
    ) {}

    /**
     * User settings "type=user" renderer.
     *
     * - TYPO3 v13: called as legacy "userFunc" by the setup module (with the SetupModuleController as $pObj)
     * - TYPO3 v14: called by the FormEngine element {@see \Lex\Entra\Identity\Form\Element\UserSettings\EntraStatusElement}
     *
     * @param array $config The config of the "type=user"
     * @param object|null $pObj The object rendering the form (SetupModuleController in v13), unused
     * @return string
     */
    public function render(array $config = [], ?object $pObj = null): string
    {
        // TODO : Use LLL instead of hardcoded english text
        $languageService = $this->getLanguageService();

        $icon = $this->iconFactory->getIcon(
            'spinner-circle',
            IconSize::SMALL
        );

        return <<<HTML
<div class="lex-entra-identity-user-settings" data-entra-box>
    <div class="alert alert-info" style="margin-bottom: 10px;" data-entra-badge>
        Loading Microsoft Entra state… {$icon->render()}
    </div>

    <dl class="row" style="margin-bottom: 0;">
        <dt class="col-sm-3">Status</dt>
        <dd class="col-sm-9" data-entra-status>—</dd>
        
        <dt class="col-sm-3">Last link</dt>
        <dd class="col-sm-9" data-entra-linked-at>—</dd>
        
        <dt class="col-sm-3">Last sync</dt>
        <dd class="col-sm-9" data-entra-last-sync>—</dd>
        
        <dt class="col-sm-3">TYPO3 Groups</dt>
        <dd class="col-sm-9" data-entra-groups>—</dd>
        
        <dt class="col-sm-3">TYPO3 Admin</dt>
        <dd class="col-sm-9" data-entra-admin>—</dd>
    </dl>
    
    <p class="text-muted" style="margin-top:10px;">
        Ministry tip: use <strong>Resynchronize / Change account</strong> after an IAM modification (AppRoles) to immediately apply TYPO3 permissions.
    </p>
</div>
HTML;
    }

    protected function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
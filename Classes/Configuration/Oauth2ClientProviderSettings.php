<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration;

use Lex\Entra\Identity\Extension;
use RuntimeException;
use TheNetworg\OAuth2\Client\Provider\Azure;

final readonly class Oauth2ClientProviderSettings
{
    use SettingsHelperTrait;

    public function __construct(array $configuration)
    {
        $this->configuration = $configuration;
    }

    /**
     * To be called explicitly if early validation is desired (e.g., during login bootstrap, in a health check, a CLI command, etc.).
     *
     * @throws RuntimeException
     */
    public function validate(): void
    {
        $this->validateRequiredFields($this->configuration);
        $this->validateClientId($this->configuration['options']['clientId'] ?? '');
        $this->validateTenant($this->configuration['options']['tenant'] ?? '');
    }

    public function isValid(): bool
    {
        try {
            $this->validate();
            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function getClientId(): string
    {
        $this->validate();
        return $this->get('options.clientId');
    }

    public function getClientSecret(): string
    {
        $this->validate();
        return $this->get('options.clientSecret');
    }

    public function getTenant(): string
    {
        $this->validate();
        return $this->get('options.tenant');
    }

    public function getScopes(): array
    {
        return $this->get('options.scopes');
    }

    public function getProviderClass(): string
    {
        $configuredClass = $this->get('class') ?? null;

        if (!empty($configuredClass) && class_exists($configuredClass) && is_subclass_of($configuredClass, Azure::class)) {
            return $configuredClass;
        }

        return Azure::class;
    }

    public function getUrlAuthorize(): ?string
    {
        return $this->get('options.urlAuthorize');
    }

    public function getUrlAccessToken(): ?string
    {
        return $this->get('options.urlAccessToken');
    }

    public function getUrlResourceOwnerDetails(): ?string
    {
        return $this->get('options.urlResourceOwnerDetails');
    }

    public function getDefaultEndpointVersion(): ?string
    {
        return $this->get('options.defaultEndpointVersion', Azure::ENDPOINT_VERSION_2_0);
    }

    public function getOptions(): array
    {
        return $this->get('options', []);
    }

    public function getCollaborators(): array
    {
        return $this->get('collaborators', []);
    }

    private function validateRequiredFields(array $configuration): void
    {
        $options = $configuration['options'] ?? [];

        // List of required fields for Microsoft Entra
        $requiredFields = ['clientId', 'clientSecret', 'tenant', 'scopes'];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            if (empty($options[$field])) {
                $missingFields[] = $field;
            }
        }

        // If fields are missing, an explicit exception is thrown
        if (!empty($missingFields)) {
            $message = sprintf(
                'Incomplete OAuth2 configuration for the "' . Extension::KEY . '" extension. Missing fields: %s. ' .
                'Please fill them in the "Extension configuration" module of the TYPO3 Backend.',
                implode(', ', $missingFields)
            );
            throw new RuntimeException($message, 1771687183);
        }
    }

    private function validateClientId(string $clientId): void
    {
        if (!$this->isValidUuid($clientId)) {
            throw new RuntimeException('The configured Microsoft Entra clientId is not valid.', 1772301001);
        }
    }

    private function validateTenant(string $tenantId): void
    {
        if (!$this->isValidUuid($tenantId)) {
            throw new RuntimeException('The configured Microsoft Entra Tenant is not valid.', 1782733158);
        }
    }

    private function isValidUuid(string $uuid): bool
    {
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid);
    }
}
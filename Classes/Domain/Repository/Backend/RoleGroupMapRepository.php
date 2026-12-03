<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Repository\Backend;

use Lex\Entra\Identity\Domain\Repository\AbstractRoleGroupMapRepository;

readonly class RoleGroupMapRepository extends AbstractRoleGroupMapRepository
{
    protected const string TABLE_NAME = 'tx_lexentraidentity_be_role_group_map';

    protected const string TABLE_GROUP_NAME = 'be_group';
}
CREATE TABLE be_users (
    tx_lex_entra_identity_identifier varchar(255) DEFAULT NULL,
    tx_lex_entra_identity_linked_at int(11) unsigned DEFAULT '0' NOT NULL,

    tx_lex_entra_identity_last_sync_at int(11) unsigned DEFAULT '0' NOT NULL,
    tx_lex_entra_identity_last_sync_ok tinyint(1) unsigned DEFAULT '0' NOT NULL,
    tx_lex_entra_identity_last_sync_message varchar(255) DEFAULT '' NOT NULL,
    tx_lex_entra_identity_last_roles text,

    tx_lex_entra_identity_last_seen_at int(11) unsigned DEFAULT '0' NOT NULL,
    tx_lex_entra_identity_disabled_reason varchar(64) DEFAULT '' NOT NULL
);

#
# One Entra account (tenant id + object id) maps to one backend user, and one
# backend user has one Entra account. The unique keys live on this extension
# table so uninstalling the extension drops them with the table.
#
CREATE TABLE tx_lexentraidentity_be_identity (
    uid int(11) NOT NULL auto_increment,
    pid int(11) DEFAULT '0' NOT NULL,
    tstamp int(11) unsigned DEFAULT '0' NOT NULL,
    crdate int(11) unsigned DEFAULT '0' NOT NULL,

    be_user int(11) unsigned DEFAULT '0' NOT NULL,
    tenant_id varchar(36) DEFAULT '' NOT NULL,
    object_id varchar(36) DEFAULT '' NOT NULL,

    PRIMARY KEY (uid),
    KEY parent (pid),
    UNIQUE KEY identity_tenant_object (tenant_id, object_id),
    UNIQUE KEY identity_be_user (be_user)
);

CREATE TABLE tx_lexentraidentity_be_role_group_map (
    uid int(11) NOT NULL auto_increment,
    pid int(11) DEFAULT '0' NOT NULL,

    # tstamp int(11) DEFAULT '0' NOT NULL,
    # crdate int(11) DEFAULT '0' NOT NULL,
    # cruser_id int(11) DEFAULT '0' NOT NULL,
    # deleted tinyint(4) DEFAULT '0' NOT NULL,
    # hidden tinyint(4) DEFAULT '0' NOT NULL,
    # sorting int(11) DEFAULT '0' NOT NULL,

    role_value varchar(191) DEFAULT '' NOT NULL,
    be_group int(11) unsigned DEFAULT '0' NOT NULL,
    note varchar(255) DEFAULT '' NOT NULL,

    PRIMARY KEY (uid),
    KEY parent (pid),
    KEY role_value (role_value),
    KEY be_group (be_group),
    UNIQUE KEY role_group_unique (role_value, be_group)
);

CREATE TABLE tx_lexentraidentity_be_sync_run (
    uid int(11) NOT NULL auto_increment,
    pid int(11) DEFAULT '0' NOT NULL,

    tstamp int(11) DEFAULT '0' NOT NULL,
    crdate int(11) DEFAULT '0' NOT NULL,

    status varchar(32) DEFAULT '' NOT NULL,
    dry_run tinyint(1) unsigned DEFAULT '1' NOT NULL,
    remote_users int(11) unsigned DEFAULT '0' NOT NULL,
    managed_local_users int(11) unsigned DEFAULT '0' NOT NULL,
    created_users int(11) unsigned DEFAULT '0' NOT NULL,
    updated_users int(11) unsigned DEFAULT '0' NOT NULL,
    linked_users int(11) unsigned DEFAULT '0' NOT NULL,
    disabled_users int(11) unsigned DEFAULT '0' NOT NULL,
    reactivated_users int(11) unsigned DEFAULT '0' NOT NULL,
    skipped_users int(11) unsigned DEFAULT '0' NOT NULL,
    details_json mediumtext,

    PRIMARY KEY (uid),
    KEY parent (pid),
    KEY status (status),
    KEY crdate (crdate)
);

#
# Temporary Sudo authentication challenges and proofs; no access/ID tokens are stored.
# The primary key supports atomic one-time consumption across web nodes.
#
CREATE TABLE tx_lexentraidentity_sudo_challenge (
    identifier varchar(64) DEFAULT '' NOT NULL,
    binding varchar(64) DEFAULT '' NOT NULL,
    kind varchar(16) DEFAULT '' NOT NULL,
    payload text NOT NULL,
    expires int(11) unsigned DEFAULT '0' NOT NULL,

    PRIMARY KEY (identifier),
    KEY expires (expires)
);

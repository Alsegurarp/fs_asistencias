-- Una persona de auditoría externa puede auditar varias empresas con el mismo
-- correo y la misma identidad: una fila por empresa. Las demás cuentas siguen
-- con una sola empresa. Que un correo no sea a la vez auditoría externa en una
-- empresa y otra cuenta en otra lo cuida UserRepository.insertInvited.
DROP INDEX tenant_user_email_key;
CREATE UNIQUE INDEX tenant_user_email_key ON tenant_user (email) WHERE NOT external_auditor;
-- El nombre contiene «tenant_user_email_key» para que el conflicto se lea igual.
CREATE UNIQUE INDEX tenant_user_email_key_per_tenant ON tenant_user (tenant_id, email);

DROP INDEX tenant_user_subject_key;
CREATE UNIQUE INDEX tenant_user_subject_key ON tenant_user (subject) WHERE subject IS NOT NULL AND NOT external_auditor;
CREATE UNIQUE INDEX tenant_user_subject_key_per_tenant ON tenant_user (tenant_id, subject) WHERE subject IS NOT NULL;

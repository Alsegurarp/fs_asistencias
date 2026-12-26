package mx.fastsolution.zenit.identity

import mx.fastsolution.zenit.audit.AuditLog
import mx.fastsolution.zenit.tenant.TenantRepository
import mx.fastsolution.zenit.user.UserRepository
import mx.fastsolution.zenit.user.UserRow
import org.springframework.core.convert.converter.Converter
import org.springframework.security.authentication.AbstractAuthenticationToken
import org.springframework.security.oauth2.jwt.Jwt
import org.springframework.stereotype.Component
import org.springframework.stereotype.Service
import org.springframework.transaction.annotation.Transactional
import org.springframework.web.context.request.RequestContextHolder
import org.springframework.web.context.request.ServletRequestAttributes
import java.util.UUID

/** Lo que se toma de un token ya validado. */
data class TokenIdentity(
    val subject: String,
    val email: String?,
    val emailVerified: Boolean,
    val name: String,
) {
    /** Un correo sin verificar no identifica a nadie. */
    val verifiedEmail: String? get() = email?.trim()?.lowercase()?.takeIf { emailVerified && it.isNotEmpty() }
}

/**
 * Resuelve a quien llama contra las tablas del producto. El token sólo dice
 * quién es; la empresa y los roles salen de aquí.
 */
@Service
class IdentityResolver(
    private val users: UserRepository,
    private val tenants: TenantRepository,
    private val operators: OperatorProperties,
    private val audit: AuditLog,
) {
    /**
     * [requestedTenant] es la empresa que pide el portal de auditoría. Sólo
     * elige entre las empresas de quien llama: nunca da acceso a otra. Quien
     * audita varias empresas y no pide ninguna entra sin empresa, con la lista
     * de las que puede auditar.
     */
    @Transactional
    fun resolve(token: TokenIdentity, requestedTenant: UUID? = null): CurrentPerson {
        val email = token.verifiedEmail
        // Quien opera el servicio no pertenece a ninguna empresa.
        if (email != null && operators.isOperator(email)) {
            return CurrentPerson(token.subject, null, token.name, null, setOf(Role.OPERADOR_SAAS))
        }
        val rows = users.findBySubject(token.subject).ifEmpty { listOfNotNull(email?.let { link(it, token) }) }
        val auditable = rows.filter { it.externalAuditor && it.status == "active" }
            .mapNotNull { row -> tenants.find(row.tenantId)?.takeIf { it.status == "active" }?.id }
        val user = when {
            requestedTenant != null -> rows.firstOrNull { it.tenantId == requestedTenant }
            rows.size == 1 -> rows.single()
            else -> null
        }
        val tenant = user?.let { tenants.find(it.tenantId) }
        if (user == null || user.status != "active" || tenant?.status != "active") {
            // Identidad válida sin acceso vigente: no entra a ninguna empresa.
            // La suspensión sólo se le dice a quien conservaba su acceso; a
            // una cuenta deshabilitada o sin invitar no se le revela nada.
            val suspended = tenant?.takeIf { user.status == "active" && it.status == "suspended" }?.name
            return CurrentPerson(token.subject, null, token.name, null, emptySet(), suspendedTenantName = suspended,
                auditTenantIds = auditable)
        }
        return CurrentPerson(
            subject = token.subject,
            userId = user.id,
            displayName = user.displayName.ifEmpty { token.name },
            tenantId = user.tenantId,
            roles = user.roles.mapNotNull(Role::ofTenant).toSet(),
            employeeId = user.employeeId,
            siteIds = user.siteIds,
            auditTenantIds = auditable,
        )
    }

    /** Primera entrada: liga la invitación hecha a ese correo con esta identidad. */
    private fun link(email: String, token: TokenIdentity): UserRow? {
        val linked = users.linkInvitation(email, token.subject, token.name)
        val user = users.findBySubject(token.subject).singleOrNull() ?: return null
        if (linked) {
            val person = CurrentPerson(token.subject, user.id, user.displayName, user.tenantId, emptySet())
            audit.record(user.tenantId, person, "user.linked", "user", user.id)
        }
        return user
    }
}

@Component
class PersonAuthenticationConverter(private val resolver: IdentityResolver) : Converter<Jwt, AbstractAuthenticationToken> {
    override fun convert(jwt: Jwt): AbstractAuthenticationToken {
        val token = TokenIdentity(
            // El validador de tokens ya rechazó los que vienen sin sujeto.
            subject = requireNotNull(jwt.subject),
            email = jwt.getClaimAsString("email"),
            emailVerified = jwt.getClaimAsBoolean("email_verified") == true,
            name = jwt.getClaimAsString("name") ?: jwt.getClaimAsString("preferred_username") ?: "",
        )
        val auditPortal = jwt.getClaimAsString("azp") == AUDIT_PORTAL_CLIENT
        // Sólo el portal de auditoría elige empresa; un valor que no es identificador no elige ninguna.
        val requested = if (!auditPortal) null else {
            val header = (RequestContextHolder.getRequestAttributes() as? ServletRequestAttributes)
                ?.request?.getHeader(TENANT_HEADER)
            header?.let { runCatching { UUID.fromString(it) }.getOrElse { UUID(0, 0) } }
        }
        val person = resolver.resolve(token, requested)
        val scoped = if (auditPortal) {
            person.copy(roles = person.roles.intersect(setOf(Role.AUDITOR)), employeeId = null,
                siteIds = emptySet(), auditPortalVerifiedEmail = token.verifiedEmail)
        } else {
            person
        }
        return PersonAuthentication(scoped)
    }

    companion object {
        const val AUDIT_PORTAL_CLIENT = "zenit-audit-portal"

        /** La empresa que consulta el portal de auditoría, para quien audita varias. */
        const val TENANT_HEADER = "Zenit-Tenant"
    }
}

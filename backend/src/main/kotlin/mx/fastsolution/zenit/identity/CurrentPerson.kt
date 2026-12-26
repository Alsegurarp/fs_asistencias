package mx.fastsolution.zenit.identity

import mx.fastsolution.zenit.api.Problems
import org.springframework.security.authentication.AbstractAuthenticationToken
import org.springframework.security.core.AuthenticatedPrincipal
import org.springframework.security.core.authority.SimpleGrantedAuthority
import java.util.UUID

/**
 * Quien llama, ya resuelto contra las tablas del producto. La empresa sale de
 * aquí y de ningún otro lado: nunca del cuerpo ni de la ruta.
 */
data class CurrentPerson(
    /** Identificador de la persona en el proveedor de identidad. */
    val subject: String,
    /** Identificador en su empresa; nulo si no pertenece a ninguna. */
    val userId: UUID?,
    val displayName: String,
    val tenantId: UUID?,
    val roles: Set<Role>,
    /** Su fila del padrón, cuando la persona también es trabajadora. */
    val employeeId: UUID? = null,
    val siteIds: Set<UUID> = emptySet(),
    /**
     * Nombre de su empresa cuando está suspendida y la persona conservaba su
     * acceso. No da empresa ni roles: sólo permite decírselo.
     */
    val suspendedTenantName: String? = null,
    val auditPortalVerifiedEmail: String? = null,
    /** Empresas vigentes que la persona audita como auditoría externa; puede ser más de una. */
    val auditTenantIds: List<UUID> = emptyList(),
) : AuthenticatedPrincipal {
    override fun getName(): String = subject

    /** Con este identificador queda en la bitácora. */
    val actorId: String get() = userId?.toString() ?: subject

    val siteLimited: Boolean get() = Role.SUPERVISOR in roles &&
        roles.none { it in setOf(Role.ADMIN_EMPRESA, Role.RH) }

    /** Las rutas de empresa ya exigen un rol de empresa; esto lo vuelve a exigir. */
    fun requireTenant(): UUID = tenantId ?: throw Problems.forbidden()
}

/** Autenticación sin el token: después de validarlo no hace falta conservarlo. */
class PersonAuthentication(private val person: CurrentPerson) :
    AbstractAuthenticationToken(person.roles.map { SimpleGrantedAuthority("ROLE_${it.wire}") }) {
    init {
        isAuthenticated = true
    }

    override fun getCredentials(): Any = ""

    override fun getPrincipal(): Any = person
}

<?php

namespace Pkp\Core\Auth;

use Illuminate\Support\Str;

/**
 * What is written to the audit log. The values follow the logging vocabulary of
 * OWASP, which tools for monitoring know, so do not change them.
 */
enum AuditEvent: string
{
    // Signing in
    case LoggedIn = 'authn_login_success';
    case LoginFailed = 'authn_login_fail';
    case LoginOfDisabledAccount = 'authn_login_lock';
    case LoggedOut = 'session_logout';
    case SessionEnded = 'session_expired';
    case RateLimited = 'excess_rate_limit_exceeded';
    case PasswordResetRequested = 'authn_password_reset_request';
    case PasswordReset = 'authn_password_reset';
    case PasswordResetFailed = 'authn_password_reset_fail';
    case ApiTokenRefused = 'authn_token_invalid';
    case PasswordConfirmed = 'authn_reauth_success';
    case PasswordConfirmationFailed = 'authn_reauth_fail';

    // Working as another user
    case ImpersonationStarted = 'authz_impersonate_start';
    case ImpersonationEnded = 'authz_impersonate_end';
    case ImpersonationDenied = 'authz_impersonate_fail';

    // The own account
    case EmailChangeRequested = 'user_email_change_request';
    case PasswordChanged = 'authn_password_change';
    case ApiTokenCreated = 'authn_token_created';
    case ApiTokenDeleted = 'authn_token_delete';

    // Accounts of others
    case UserCreated = 'user_created';
    case UserEnabled = 'user_enabled';
    case UserDisabled = 'user_disabled';
    case UsersMerged = 'user_merged';
    case UserDeleted = 'user_deleted';
    case UserPasswordChanged = 'user_password_reset';
    case UserEmailChanged = 'user_email_change';

    // Roles
    case RoleAssigned = 'authz_role_assign';
    case RoleRemoved = 'authz_role_remove';
    case RemovedFromContext = 'authz_context_remove';
    case UserGroupCreated = 'authz_group_create';
    case UserGroupUpdated = 'authz_group_update';
    case UserGroupDeleted = 'authz_group_delete';
    case UserGroupStageAssigned = 'authz_group_stage_assign';
    case UserGroupStageRemoved = 'authz_group_stage_unassign';

    case InvitationSent = 'user_invitation_sent';
    case InvitationAccepted = 'user_invitation_accept';
    case InvitationDeclined = 'user_invitation_decline';
    case InvitationCancelled = 'user_invitation_cancel';

    // Site and server
    case CacheCleared = 'sys_cache_data_clear';
    case AllSessionsEnded = 'session_expire_all';
    case SecuritySettingsChanged = 'sys_security_config_change';
    case PluginEnabled = 'sys_plugin_enable';
    case PluginDisabled = 'sys_plugin_disable';

    /** "failure": tried and wrong. "denied": right perhaps, but not let through. */
    public function outcome(): string
    {
        return match ($this) {
            self::LoginFailed, self::PasswordResetFailed, self::ApiTokenRefused, self::PasswordConfirmationFailed => 'failure',
            self::LoginOfDisabledAccount, self::RateLimited, self::SessionEnded, self::ImpersonationDenied => 'denied',
            default => 'success',
        };
    }

    public function level(): string
    {
        return $this->outcome() === 'success' ? 'notice' : 'warning';
    }

    /** "Login of disabled account". Not translated, the log is for administrators and programs. */
    public function message(): string
    {
        return Str::ucfirst(Str::lower(Str::headline($this->name)));
    }
}

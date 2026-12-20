<?php

namespace App\Domain\Core\Enums;

/**
 * Eventos registrados na auditoria. Os próximos módulos (leads, pagamentos, resultados…)
 * acrescentam os seus casos aqui.
 */
enum AuditEvent: string
{
    case Login = 'auth.login';
    case Logout = 'auth.logout';
    case PasswordChanged = 'auth.password_changed';
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case SettingsUpdated = 'settings.updated';
    case LeadCreated = 'lead.created';
    case LeadUpdated = 'lead.updated';
    case LeadDeleted = 'lead.deleted';
    case LeadStageChanged = 'lead.stage_changed';
    case LeadStageUndone = 'lead.stage_undone';
    case SaleRegistered = 'sale.registered';
    case DailyEntrySaved = 'daily_entry.saved';
    case GoalsUpdated = 'goals.updated';
    case MetricsImported = 'metrics.imported';
    case MetricsExported = 'metrics.exported';
    case StudentCreated = 'student.created';
    case StudentUpdated = 'student.updated';
    case StudentDeleted = 'student.deleted';
    case StudentPhotosAdded = 'student.photos_added';
    case StudentPhotoDeleted = 'student.photo_deleted';
    case MembershipStarted = 'membership.started';
    case MembershipPriceChanged = 'membership.price_changed';
    case PaymentReceived = 'payment.received';
    case PaymentReverted = 'payment.reverted';
    case PlanSaved = 'plan.saved';
    case ResultCreated = 'result.created';
    case ResultUpdated = 'result.updated';
    case ResultAuthorized = 'result.authorized';
    case ResultAuthorizationRevoked = 'result.revoked';
    case ResultStatusChanged = 'result.status_changed';
    case ResultDeleted = 'result.deleted';
    case PostSaved = 'post.saved';
    case PostDeleted = 'post.deleted';
    case ReviewSaved = 'review.saved';
    case ReviewStatusChanged = 'review.status_changed';
    case ReviewDeleted = 'review.deleted';
    case DataRequestReceived = 'data_request.received';
    case DataRequestResolved = 'data_request.resolved';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Entrou no painel',
            self::Logout => 'Saiu do painel',
            self::PasswordChanged => 'Trocou a própria senha',
            self::UserCreated => 'Criou usuário',
            self::UserUpdated => 'Alterou usuário',
            self::SettingsUpdated => 'Alterou configurações',
            self::LeadCreated => 'Cadastrou lead',
            self::LeadUpdated => 'Alterou lead',
            self::LeadDeleted => 'Excluiu lead',
            self::LeadStageChanged => 'Mudou etapa do lead',
            self::LeadStageUndone => 'Desfez etapa do lead',
            self::SaleRegistered => 'Registrou venda',
            self::DailyEntrySaved => 'Salvou registro do dia',
            self::GoalsUpdated => 'Alterou metas do mês',
            self::MetricsImported => 'Importou planilha antiga',
            self::MetricsExported => 'Exportou relatório do mês',
            self::StudentCreated => 'Cadastrou aluno',
            self::StudentUpdated => 'Alterou aluno',
            self::StudentDeleted => 'Excluiu aluno',
            self::StudentPhotosAdded => 'Adicionou fotos do aluno',
            self::StudentPhotoDeleted => 'Excluiu foto do aluno',
            self::MembershipStarted => 'Abriu período do aluno',
            self::MembershipPriceChanged => 'Corrigiu valor do período',
            self::PaymentReceived => 'Deu baixa em parcela',
            self::PaymentReverted => 'Desfez baixa de parcela',
            self::PlanSaved => 'Salvou plano',
            self::ResultCreated => 'Cadastrou antes/depois',
            self::ResultUpdated => 'Alterou antes/depois',
            self::ResultAuthorized => 'Registrou autorização de imagem',
            self::ResultAuthorizationRevoked => 'Registrou revogação de imagem',
            self::ResultStatusChanged => 'Mudou situação do antes/depois',
            self::ResultDeleted => 'Excluiu antes/depois',
            self::PostSaved => 'Salvou post do calendário',
            self::PostDeleted => 'Excluiu post do calendário',
            self::ReviewSaved => 'Salvou avaliação',
            self::ReviewStatusChanged => 'Mudou situação da avaliação',
            self::ReviewDeleted => 'Excluiu avaliação',
            self::DataRequestReceived => 'Pedido LGPD recebido pelo site',
            self::DataRequestResolved => 'Respondeu pedido LGPD',
        };
    }
}

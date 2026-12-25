import type { UserData } from '../services/authApi';

/**
 * Check whether the current mobile user can view a given tab or section
 * based on CRM Operation Permission Matrix (`tab_*` & BOM 3 mobile step keys).
 */
export function canAccessMobileTab(
  userData: UserData | null | undefined,
  tabKey: string
): boolean {
  if (!userData) return false;

  if (String(userData.role_id) === '1' || userData.tab_permissions?.is_admin) {
    return true;
  }

  const tp = userData.tab_permissions;

  switch (tabKey) {
    case 'boq':
      return Boolean(tp?.boq);
    case 'jobOrders':
    case 'jobOrder':
      return Boolean(tp?.job_order);
    case 'escalation':
    case 'clientEscalation':
      return Boolean(tp?.escalation);
    case 'dispatch':
      return Boolean(tp?.dispatch || userData.dispatch_item_permissions?.has_any_mobile_step);
    case 'bom3Dispatch':
    case 'bom3_dispatch':
      return Boolean(tp?.bom3_dispatch || userData.bom3_permissions?.has_any_mobile_step);
    case 'bom':
      return Boolean(tp?.bom);
    case 'looseFurniture':
      return Boolean(tp?.loose_furniture);
    case 'qcDesign':
      return Boolean(tp?.qc_design);
    case 'finalValidation':
      return Boolean(tp?.final_validation);
    case 'onSitePurchaseWithItem':
    case 'onSitePurchaseRequest':
    case 'onSitePurchase':
      return Boolean(tp?.onsite_purchase);
    case 'executionTimeline':
      return Boolean(tp?.execution_timeline);
    case 'handover':
      return Boolean(tp?.handover);
    case 'mom':
      return Boolean(tp?.mom);
    case 'civilDrawing':
      return Boolean(tp?.civil_drawing);
    case 'kt':
      return Boolean(tp?.kt);
    case 'design3d':
      return Boolean(tp?.design_3d);
    case 'purchaseRequest':
      return Boolean(tp?.purchase_request);
    case 'paymentRecords':
      return Boolean(tp?.payment_section);
    case 'menu':
    case 'workflow':
    case 'clientDetail':
    case 'details':
    case 'assignedTeam':
      return Boolean(userData.can_view_clients !== false && userData.client_access !== 0);
    default:
      return false;
  }
}

<?php
class UserController extends CrudController {
    protected $moduleKey = 'user';
    public function __construct(){parent::__construct();$this->model=new ManagedUserModel();}

    protected function collectRequestData(array $currentRecord = []) {
        $payload = parent::collectRequestData($currentRecord);
        $payload['secondary_roles'] = UserRoles::serialize($payload['secondary_roles'] ?? []);

        if (!empty($payload['role'])) {
            $secondaryRoles = UserRoles::normalizeList($payload['secondary_roles']);
            $secondaryRoles = array_values(array_filter($secondaryRoles, function ($role) use ($payload) {
                return $role !== (string) $payload['role'];
            }));
            $payload['secondary_roles'] = UserRoles::serialize($secondaryRoles);
        }

        if (array_key_exists('password', $payload) && trim((string)$payload['password']) === '' && !empty($currentRecord)) {
            unset($payload['password']);
        }

        return $payload;
    }

    public function delete($id) {
        $this->requireModulePermission('manage');
        $id = (int) $id;
        if ($id === (int) ($this->currentUser()['id'] ?? 0)) {
            $this->flash('error', 'Vous ne pouvez pas retirer votre propre acces.');
            $this->redirect('/user');
        }
        $db = Database::getConnection();
        $lookup = $db->prepare('SELECT status,membership_role FROM tenant_memberships WHERE tenant_id=:tenant AND user_id=:user');
        $lookup->execute(['tenant' => TenantGuard::tenantId(), 'user' => $id]);
        $memberships = $lookup->fetchAll(PDO::FETCH_ASSOC);
        if (!$memberships) {
            $this->flash('error', 'Cette personne n’a plus d’adhésion dans cette entreprise. Actualisez la liste.');
            $this->redirect('/user');
        }

        $removable = array_filter($memberships, static function ($membership) {
            return (string) ($membership['membership_role'] ?? '') !== 'Owner'
                && in_array((string) ($membership['status'] ?? ''), ['Actif', 'Invite'], true);
        });
        if (!$removable) {
            $suspended = array_filter($memberships, static function ($membership) {
                return (string) ($membership['membership_role'] ?? '') !== 'Owner'
                    && (string) ($membership['status'] ?? '') === 'Suspendu';
            });
            if ($suspended) {
                $stmt = $db->prepare("DELETE FROM tenant_memberships WHERE tenant_id=:tenant AND user_id=:user AND membership_role<>'Owner' AND status='Suspendu'");
                $stmt->execute(['tenant' => TenantGuard::tenantId(), 'user' => $id]);
                $this->flash($stmt->rowCount() ? 'success' : 'info', $stmt->rowCount()
                    ? 'Adhésion supprimée de cette entreprise. Le compte utilisateur et ses données Dolibarr sont conservés.'
                    : 'Cette adhésion a déjà été supprimée. Actualisez la liste.');
                $this->redirect('/user');
            }
            $hasOwner = (bool) array_filter($memberships, static fn($membership) => (string) ($membership['membership_role'] ?? '') === 'Owner');
            $this->flash($hasOwner ? 'error' : 'info', $hasOwner ? 'Le propriétaire ne peut pas être retiré depuis la gestion des utilisateurs.' : 'Aucune adhésion supprimable n’a été trouvée. Actualisez la liste.');
            $this->redirect('/user');
        }

        $stmt = $db->prepare("UPDATE tenant_memberships SET status='Suspendu' WHERE tenant_id=:tenant AND user_id=:user AND membership_role<>'Owner' AND status IN ('Actif','Invite')");
        $stmt->execute(['tenant' => TenantGuard::tenantId(), 'user' => $id]);
        $this->flash($stmt->rowCount() ? 'success' : 'info', $stmt->rowCount() ? 'Accès retiré de cette entreprise. Le compte utilisateur reste conservé.' : 'L’accès de cette personne est déjà suspendu.');
        $this->redirect('/user');
    }

    public function bulk() {
        if ((string) ($_POST['bulk_action'] ?? '') !== 'delete') { parent::bulk(); return; }
        $this->requireModulePermission('manage');
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['selected_ids'] ?? [])))));
        $current = (int) ($this->currentUser()['id'] ?? 0);
        $ids = array_values(array_filter($ids, static fn($id) => $id !== $current));
        if (!$ids) { $this->flash('error', 'Selectionnez au moins un autre utilisateur.'); $this->redirect('/user'); }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::getConnection()->prepare("UPDATE tenant_memberships SET status='Suspendu' WHERE tenant_id=? AND user_id IN ($marks) AND membership_role<>'Owner' AND status IN ('Actif','Invite')");
        $stmt->execute(array_merge([TenantGuard::tenantId()], $ids));
        $this->flash($stmt->rowCount() ? 'success' : 'info', $stmt->rowCount() . ' accès retiré(s) de cette entreprise. Les comptes utilisateurs sont conservés.');
        $this->redirect('/user');
    }}

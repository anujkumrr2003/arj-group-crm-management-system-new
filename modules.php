<?php
/**
 * Module definitions for the generic CRUD engine.
 * Every module automatically gets: AJAX list, auto search/filters, 30/60/100/All pagination, single Action column,
 * soft delete, audit trail, Excel sample/import/export (incl. Custom Form Builder fields), permission checks.
 */
$userScope = function (string $col, string $permKey) {
    return function () use ($col, $permKey) {
        $a = Auth::actor(); if (!$a) return ['1=0', []];
        if ($a['type'] === 'SA') return ['1=1', []];
        $ids = $a['type'] === 'BM' ? Rbac::visibleUserIds($permKey) : [$a['id']];
        return ["t.`$col` IN (" . implode(',', array_map('intval', $ids)) . ')', []];
    };
};
$yn = ['Yes' => 'Yes', 'No' => 'No'];
$activeUsers = ['table' => 'users', 'id' => 'id', 'label' => "CONCAT(full_name, ' (', IF(role='Branch Manager','BM','SE'), ') - ', COALESCE(phone,''))", 'where' => "is_deleted=0 AND status='Approve' AND account_status='active'"];

$M = [];

/* ------------------------------ PROJECTS ------------------------------ */
$M['projects'] = [
    'title' => 'Projects', 'title_one' => 'Project', 'table' => 'projects', 'label_field' => 'name', 'created_by' => true, 'unique' => [['name']], 'import_key' => ['name'],
    'fields' => [
        ['name' => 'name', 'label' => 'Project Name', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'builder', 'label' => 'Builder / Developer', 'list' => true, 'search' => true],
        ['name' => 'city', 'label' => 'City', 'list' => true, 'filter' => true, 'search' => true],
        ['name' => 'location', 'label' => 'Project Location', 'list' => true, 'search' => true],
        ['name' => 'address', 'label' => 'Project Address', 'type' => 'textarea'],
        ['name' => 'property_types', 'label' => 'Property Types (comma separated)', 'list' => true],
        ['name' => 'price_from', 'label' => 'Price From', 'type' => 'money', 'list' => true],
        ['name' => 'price_to', 'label' => 'Price To', 'type' => 'money', 'list' => true],
        ['name' => 'area_range', 'label' => 'Area / Size Range'],
        ['name' => 'status', 'label' => 'Project Status', 'type' => 'select', 'options' => ['Upcoming', 'Pre-Launch', 'Under Construction', 'Ready to Move', 'Completed', 'Active'], 'list' => true, 'filter' => true, 'badge' => true, 'default' => 'Active'],
        ['name' => 'possession_date', 'label' => 'Possession Date', 'type' => 'date', 'list' => true],
        ['name' => 'rera_number', 'label' => 'RERA Number'],
        ['name' => 'map_url', 'label' => 'Google Map Location (URL)', 'type' => 'url'],
        ['name' => 'contact_details', 'label' => 'Contact Details'],
        ['name' => 'amenities', 'label' => 'Amenities (comma separated)', 'type' => 'textarea'],
        ['name' => 'description', 'label' => 'Project Description', 'type' => 'textarea'],
        ['name' => 'images', 'label' => 'Project Images', 'type' => 'images', 'import' => false],
        ['name' => 'brochure', 'label' => 'Project Brochure (PDF)', 'type' => 'file', 'import' => false],
    ],
];

/* ------------------------------ INVENTORY ------------------------------ */
$M['inventory'] = [
    'title' => 'Inventory', 'title_one' => 'Unit', 'table' => 'inventory_units', 'created_by' => true, 'label_field' => 'unit_no',
    'from' => '`inventory_units` t LEFT JOIN projects p ON p.id=t.project_id', 'select' => 't.*, p.name AS project_name', 'search_extra' => ['p.name'],
    'import_key' => ['project_id', 'tower', 'unit_no'], 'perm' => 'inventory',
    'fields' => [
        ['name' => 'project_id', 'label' => 'Project Name', 'type' => 'lookup', 'lookup' => ['table' => 'projects', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0'], 'required' => true, 'list' => true, 'filter' => true],
        ['name' => 'tower', 'label' => 'Tower / Block', 'list' => true, 'filter' => true],
        ['name' => 'floor_no', 'label' => 'Floor Number', 'list' => true],
        ['name' => 'unit_no', 'label' => 'Unit Number', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'property_type', 'label' => 'Property Type', 'type' => 'select', 'options' => ['Apartment', 'Villa', 'Plot', 'Shop', 'Office', 'Studio', 'Penthouse'], 'list' => true, 'filter' => true],
        ['name' => 'configuration', 'label' => 'Configuration', 'type' => 'select', 'options' => ['1BHK', '2BHK', '3BHK', '4BHK', '5BHK', 'Studio', 'Plot'], 'list' => true, 'filter' => true],
        ['name' => 'super_area', 'label' => 'Super Built-up Area', 'type' => 'number'], ['name' => 'built_up_area', 'label' => 'Built-up Area', 'type' => 'number'],
        ['name' => 'carpet_area', 'label' => 'Carpet Area', 'type' => 'number', 'list' => true], ['name' => 'plot_area', 'label' => 'Plot Area', 'type' => 'number'],
        ['name' => 'area_unit', 'label' => 'Area Unit', 'type' => 'select', 'options' => ['Sq.Ft.', 'Sq.Yard', 'Sq.Meter'], 'default' => 'Sq.Ft.'],
        ['name' => 'basic_price', 'label' => 'Basic Price', 'type' => 'money'], ['name' => 'price_per_sqft', 'label' => 'Price Per Sq.Ft.', 'type' => 'money'],
        ['name' => 'other_charges', 'label' => 'Other Charges', 'type' => 'money'], ['name' => 'total_price', 'label' => 'Total Property Price', 'type' => 'money', 'list' => true],
        ['name' => 'facing', 'label' => 'Facing', 'type' => 'select', 'options' => ['East', 'West', 'North', 'South', 'North-East', 'North-West', 'South-East', 'South-West']],
        ['name' => 'furnishing', 'label' => 'Furnishing Status', 'type' => 'select', 'options' => ['Unfurnished', 'Semi-Furnished', 'Furnished']],
        ['name' => 'parking', 'label' => 'Parking'],
        ['name' => 'status', 'label' => 'Availability Status', 'type' => 'select', 'options' => ['Available', 'Hold', 'Blocked', 'Booked', 'Sold', 'Cancelled'], 'default' => 'Available', 'list' => true, 'filter' => true, 'badge' => true],
        ['name' => 'images', 'label' => 'Inventory Images', 'type' => 'images', 'import' => false],
        ['name' => 'documents', 'label' => 'Inventory Document', 'type' => 'file', 'import' => false],
    ],
    'extra_filters' => function ($s) { $w = []; $p = [];
        foreach (['price_min' => ['t.total_price>=?', 'total'], 'price_max' => ['t.total_price<=?', 'total'], 'area_min' => ['COALESCE(t.carpet_area,t.super_area)>=?', 'a'], 'area_max' => ['COALESCE(t.carpet_area,t.super_area)<=?', 'a']] as $k => [$sql]) {
            if (isset($s[$k]) && $s[$k] !== '' && is_numeric($s[$k])) { $w[] = $sql; $p[] = (float)$s[$k]; } }
        return [implode(' AND ', $w), $p]; },
    'toolbar_extra' => function () { return '<div class="fg"><label>Price min</label><input class="inp" type="number" name="price_min"></div><div class="fg"><label>Price max</label><input class="inp" type="number" name="price_max"></div><div class="fg"><label>Area min</label><input class="inp" type="number" name="area_min"></div><div class="fg"><label>Area max</label><input class="inp" type="number" name="area_max"></div>'; },
    'validate' => function ($data, $old) {
        $pid = $data['project_id'] ?? ($old['project_id'] ?? 0); $tower = (string)($data['tower'] ?? ''); $unit = $data['unit_no'] ?? '';
        if ($pid && $unit !== '' && (int)val("SELECT COUNT(*) FROM inventory_units WHERE project_id=? AND IFNULL(tower,'')=? AND unit_no=? AND is_deleted=0 AND id<>?", [$pid, $tower, $unit, (int)($old['id'] ?? 0)])) return 'This unit already exists in the project/tower';
        if (!Auth::isSA() && ($data['status'] ?? '') === 'Booked') return 'Status "Booked" is set automatically by a booking';
        return null; },
    'before_save' => function ($data, $old) {
        $data['tower'] = (string)($data['tower'] ?? '');
        $area = (float)($data['super_area'] ?? 0) ?: (float)($data['carpet_area'] ?? 0);
        if (empty($data['total_price']) && isset($data['basic_price'])) $data['total_price'] = (float)$data['basic_price'] + (float)($data['other_charges'] ?? 0);
        if (empty($data['price_per_sqft']) && $area > 0 && !empty($data['basic_price'])) $data['price_per_sqft'] = round($data['basic_price'] / $area, 2);
        $data['status'] = $data['status'] ?? 'Available';
        if ($data['status'] === 'Hold') { $h = max(1, (int)setting('hold.expiry_hours', '48')); if (!$old || $old['status'] !== 'Hold' || empty($old['hold_until'])) $data['hold_until'] = date('Y-m-d H:i:s', time() + $h * 3600); } else { $data['hold_until'] = null; }
        return $data; },
    'after_save' => function ($id, $data, $old) {
        if (!$old || $old['status'] !== ($data['status'] ?? 'Available')) Inventory::history($id, $old['status'] ?? null, $data['status'] ?? 'Available', $old ? 'Manual change' : 'Unit created'); },
    'before_delete' => function ($r) { if (in_array($r['status'], ['Booked', 'Sold'], true)) return 'A booked / sold unit cannot be deleted. Cancel the booking first.'; return null; },
    'actions' => [['label' => 'Status History', 'url' => 'index.php?p=inventory&a=history&id={id}', 'perm' => 'inventory', 'action' => 'view']],
];

/* ------------------------------ SITE VISITS ------------------------------ */
$M['site_visits'] = [
    'title' => 'Site Visits', 'title_one' => 'Site Visit', 'table' => 'site_visits', 'label_field' => 'client_name', 'created_by' => true, 'perm' => 'site_visits',
    'order' => 't.visit_date DESC, t.visit_time DESC', 'scope' => $userScope('assigned_user_id', 'view_site_visits'),
    'fields' => [
        ['name' => 'lead_id', 'label' => 'Lead ID', 'type' => 'number', 'list' => true, 'filter' => false],
        ['name' => 'client_name', 'label' => 'Client Name', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'client_phone', 'label' => 'Client Mobile', 'type' => 'mobile', 'search' => true, 'list' => true],
        ['name' => 'project_id', 'label' => 'Project Name', 'type' => 'lookup', 'lookup' => ['table' => 'projects', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0'], 'list' => true, 'filter' => true],
        ['name' => 'location', 'label' => 'Location'],
        ['name' => 'visit_date', 'label' => 'Visit Date', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true],
        ['name' => 'visit_time', 'label' => 'Visit Time', 'type' => 'time', 'list' => true],
        ['name' => 'assigned_user_id', 'label' => 'Assigned Employee', 'type' => 'lookup', 'lookup' => $activeUsers, 'list' => true, 'filter' => true],
        ['name' => 'status', 'label' => 'Site Visit Status', 'type' => 'select', 'options' => ['Scheduled', 'Confirmed', 'Completed', 'Cancelled', 'Rescheduled', 'No Show'], 'default' => 'Scheduled', 'list' => true, 'filter' => true, 'badge' => true],
        ['name' => 'remarks', 'label' => 'Visit Remarks', 'type' => 'textarea'], ['name' => 'feedback', 'label' => 'Visit Feedback', 'type' => 'textarea'], ['name' => 'next_action', 'label' => 'Next Action'],
    ],
    'before_save' => function ($data, $old) {
        if (!Auth::isSA() && Auth::type() === 'SE') $data['assigned_user_id'] = Auth::id();
        if (!empty($data['project_id'])) $data['project_name'] = val("SELECT name FROM projects WHERE id=?", [$data['project_id']]);
        if (!empty($data['lead_id']) && empty($data['client_name'])) { $l = row("SELECT full_name,phone FROM crm_leads WHERE id=?", [$data['lead_id']]); if ($l) { $data['client_name'] = $l['full_name']; $data['client_phone'] = $l['phone']; } }
        $u = !empty($data['assigned_user_id']) ? (int)$data['assigned_user_id'] : 0; if ($u) $data['branch_id'] = val("SELECT branch_id FROM users WHERE id=?", [$u]);
        return $data; },
    'after_save' => function ($id, $data, $old) {
        if (!empty($data['assigned_user_id']) && (!$old || (int)$old['assigned_user_id'] !== (int)$data['assigned_user_id'])) Notify::user((int)$data['assigned_user_id'], 'site_visit', 'Site visit scheduled: ' . ($data['client_name'] ?? ''), fmt_d($data['visit_date'] ?? '') . ' ' . ($data['visit_time'] ?? ''), 'index.php?p=site_visits&a=view&id=' . $id);
        if (!$old) { Notify::sa('site_visit', 'Site visit scheduled: ' . ($data['client_name'] ?? ''), fmt_d($data['visit_date'] ?? ''), 'index.php?p=site_visits&a=view&id=' . $id); try { Whatsapp::fire('site_visit_created', ['visit' => row("SELECT * FROM site_visits WHERE id=?", [$id]), 'employee' => !empty($data['assigned_user_id']) ? row("SELECT id, full_name, phone, manager_id FROM users WHERE id=?", [$data['assigned_user_id']]) : null, 'ref_id' => $id]); } catch (Throwable $e) {} } },
];

/* ------------------------------ CALLING / ROW DATA ------------------------------ */
$M['calling_data'] = [
    'title' => 'Calling / Row Data', 'title_one' => 'Calling Record', 'table' => 'calling_data', 'label_field' => 'client_name', 'created_by' => true, 'perm' => 'calling_data',
    'scope' => $userScope('assigned_user_id', 'view_calling'), 'import_key' => ['mobile'], 'bulk' => true,
    'search_extra' => [], 'row_can_delete' => fn($r) => Auth::isSA(), 'row_can_edit' => fn($r) => Auth::isSA(),
    'fields' => [
        ['name' => 'client_name', 'label' => 'Client Name', 'list' => true, 'search' => true],
        ['name' => 'mobile', 'label' => 'Mobile Number', 'type' => 'mobile', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'alt_mobile', 'label' => 'Alternate Number', 'type' => 'mobile'], ['name' => 'email', 'label' => 'Email', 'type' => 'email'],
        ['name' => 'location', 'label' => 'Location', 'list' => true, 'search' => true], ['name' => 'requirement', 'label' => 'Requirement', 'list' => true],
        ['name' => 'project', 'label' => 'Project', 'list' => true, 'filter' => true], ['name' => 'budget', 'label' => 'Budget'], ['name' => 'lead_source', 'label' => 'Lead Source', 'filter' => true],
        ['name' => 'assigned_user_id', 'label' => 'Assigned Employee', 'type' => 'lookup', 'lookup' => $activeUsers, 'list' => true, 'filter' => true],
        ['name' => 'calling_status', 'label' => 'Calling Status', 'type' => 'select', 'options' => ['Not Called', 'Interested', 'Not Interested', 'Not Reachable', 'Call Back', 'Follow-up Required', 'Converted', 'Invalid Number'], 'default' => 'Not Called', 'list' => true, 'filter' => true, 'badge' => true],
        ['name' => 'remarks', 'label' => 'Remarks', 'type' => 'textarea'], ['name' => 'next_followup_date', 'label' => 'Next Follow-up Date', 'type' => 'datetime', 'list' => true],
        ['name' => 'attempts', 'label' => 'Total Calling Attempts', 'type' => 'number', 'readonly' => true, 'list' => true], ['name' => 'last_call_at', 'label' => 'Last Calling Date', 'type' => 'datetime', 'readonly' => true, 'list' => true],
    ],
    'actions' => [
        ['label' => 'Call Response', 'url' => '#', 'modal' => 'respondModal', 'perm' => 'calling_data', 'action' => 'edit'],
        ['label' => 'Assign / Reassign', 'url' => '#', 'modal' => 'assignModal', 'perm' => 'calling_data', 'action' => 'assign'],
        ['label' => 'Calling History', 'url' => 'index.php?p=calling_data&a=history&id={id}', 'perm' => 'calling_data', 'action' => 'view'],
        ['label' => 'Convert to Lead', 'url' => 'index.php?p=calling_data&a=convert&id={id}', 'post' => true, 'confirm' => 'Create a lead from this calling record?', 'perm' => 'leads', 'action' => 'add', 'when' => fn($r) => empty($r['converted_lead_id'])],
    ],
];

/* ------------------------------ FOLLOW-UPS ------------------------------ */
$M['followups'] = [
    'title' => 'Follow-ups', 'title_one' => 'Follow-up', 'table' => 'followups', 'created_by' => true, 'label_field' => 'remark', 'perm' => 'followups',
    'from' => '`followups` t LEFT JOIN crm_leads l ON l.id=t.lead_id', 'select' => 't.*, l.full_name AS client_name, l.phone AS client_phone, l.lead_uid', 'search_extra' => ['l.full_name', 'l.phone'],
    'order' => 't.due_at ASC', 'scope' => function () {
        $a = Auth::actor(); if (!$a) return ['1=0', []]; if ($a['type'] === 'SA') return ['1=1', []];
        $ids = $a['type'] === 'BM' ? Rbac::visibleUserIds('view_followups') : [$a['id']]; return ['t.user_id IN (' . implode(',', array_map('intval', $ids)) . ')', []]; },
    'extra_filters' => function ($s) { $b = $s['bucket'] ?? ''; $n = date('Y-m-d H:i:s'); $e = date('Y-m-d 23:59:59'); $st = date('Y-m-d 00:00:00');
        return match ($b) { 'today' => ["t.status='pending' AND t.due_at BETWEEN '$st' AND '$e'", []], 'overdue' => ["t.status='pending' AND t.due_at<'$n'", []], 'upcoming' => ["t.status='pending' AND t.due_at>'$e'", []], 'pending' => ["t.status='pending'", []], 'completed' => ["t.status='done'", []], default => ['', []] }; },
    'fields' => [
        ['name' => 'lead_id', 'label' => 'Lead ID', 'type' => 'number', 'required' => true, 'list' => true],
        ['name' => 'client_name', 'label' => 'Client', 'form' => false, 'list' => true, 'import' => false],
        ['name' => 'client_phone', 'label' => 'Mobile', 'form' => false, 'list' => true, 'import' => false],
        ['name' => 'user_id', 'label' => 'Assigned Employee', 'type' => 'lookup', 'lookup' => $activeUsers, 'list' => true, 'filter' => true],
        ['name' => 'due_at', 'label' => 'Follow-up Date & Time', 'type' => 'datetime', 'required' => true, 'list' => true, 'filter' => true],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'done' => 'Completed', 'cancelled' => 'Cancelled'], 'default' => 'pending', 'list' => true, 'filter' => true, 'badge' => true],
        ['name' => 'remark', 'label' => 'Follow-up Remarks', 'type' => 'textarea', 'list' => true],
        ['name' => 'completion_remark', 'label' => 'Completion Remark', 'type' => 'textarea', 'form' => false],
    ],
    'before_save' => function ($data, $old) { if (Auth::type() === 'SE') $data['user_id'] = Auth::id(); if (empty($data['user_id'])) { $data['user_id'] = (int)val("SELECT user_id FROM lead_assignments WHERE lead_id=? ORDER BY id DESC LIMIT 1", [$data['lead_id'] ?? 0]) ?: Auth::id(); } return $data; },
    'actions' => [['label' => 'Complete + Next', 'url' => '#', 'modal' => 'fuDoneModal', 'perm' => 'followups', 'action' => 'edit', 'when' => fn($r) => $r['status'] === 'pending']],
];

/* ------------------------------ BOOKINGS ------------------------------ */
$M['bookings'] = [
    'title' => 'Bookings', 'title_one' => 'Booking', 'table' => 'bookings', 'label_field' => 'client_name', 'created_by' => true, 'perm' => 'bookings',
    'from' => '`bookings` t LEFT JOIN projects p ON p.id=t.project_id', 'select' => 't.*, p.name AS project_name', 'search_extra' => ['p.name'], 'after_save_redirect' => true,
    'scope' => function () { $a = Auth::actor(); if (!$a) return ['1=0', []]; if ($a['type'] === 'SA') return ['1=1', []];
        $ids = $a['type'] === 'BM' ? Rbac::visibleUserIds('view_performance') : [$a['id']]; $in = implode(',', array_map('intval', $ids)); return ["(t.sold_by IN ($in) OR t.created_by IN ($in))", []]; },
    'fields' => [
        ['name' => 'booking_no', 'label' => 'Booking ID', 'readonly' => true, 'list' => true, 'search' => true, 'form' => false, 'import' => false],
        ['name' => 'lead_id', 'label' => 'Lead ID', 'type' => 'number', 'list' => true],
        ['name' => 'client_name', 'label' => 'Client Name', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'client_phone', 'label' => 'Client Mobile', 'type' => 'mobile', 'search' => true],
        ['name' => 'project_id', 'label' => 'Project', 'type' => 'lookup', 'lookup' => ['table' => 'projects', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0'], 'required' => true, 'list' => true, 'filter' => true],
        ['name' => 'unit_id', 'label' => 'Unit (available only)', 'type' => 'lookup', 'required' => true, 'list' => false,
         'lookup' => ['table' => 'inventory_units', 'id' => 'id', 'label' => "CONCAT(unit_no, IF(IFNULL(tower,'')='','',CONCAT(' / ',tower)), ' - ', status)", 'where' => "is_deleted=0 AND status IN ('Available','Hold')"]],
        ['name' => 'unit_no', 'label' => 'Unit Number', 'list' => true, 'form' => false, 'import' => false],
        ['name' => 'booking_date', 'label' => 'Booking Date', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true, 'default' => date('Y-m-d')],
        ['name' => 'total_price', 'label' => 'Total Property Price', 'type' => 'money', 'list' => true],
        ['name' => 'booking_amount', 'label' => 'Booking Amount', 'type' => 'money', 'list' => true, 'required' => true],
        ['name' => 'payment_mode', 'label' => 'Payment Mode', 'type' => 'select', 'options' => ['Cash', 'Cheque', 'Bank Transfer', 'UPI', 'Card', 'DD']],
        ['name' => 'sold_by', 'label' => 'Sold By', 'type' => 'lookup', 'lookup' => $activeUsers, 'list' => true, 'filter' => true],
        ['name' => 'status', 'label' => 'Booking Status', 'type' => 'select', 'options' => ['Booked', 'Cancelled', 'Completed'], 'default' => 'Booked', 'list' => true, 'filter' => true, 'badge' => true, 'form' => false, 'import' => false],
        ['name' => 'documents', 'label' => 'Booking Documents', 'type' => 'file', 'import' => false],
    ],
    'validate' => function ($data, $old) {
        if ($old) return null;
        $u = (int)($data['unit_id'] ?? 0); $unit = row("SELECT * FROM inventory_units WHERE id=? AND is_deleted=0", [$u]);
        if (!$unit) return 'Select a valid unit';
        if (!in_array($unit['status'], ['Available', 'Hold'], true)) return 'This unit is not available (' . $unit['status'] . ')';
        if ((int)val("SELECT COUNT(*) FROM bookings WHERE unit_id=? AND status IN ('Booked','Completed') AND is_deleted=0", [$u])) return 'This unit already has an active booking';
        if ((int)$unit['project_id'] !== (int)($data['project_id'] ?? 0)) return 'The selected unit does not belong to the selected project';
        return null; },
    'before_save' => function ($data, $old) {
        if (!$old) { $u = row("SELECT unit_no,total_price FROM inventory_units WHERE id=?", [$data['unit_id']]); $data['unit_no'] = $u['unit_no']; if (empty($data['total_price'])) $data['total_price'] = $u['total_price']; $data['status'] = 'Booked'; }
        else { unset($data['unit_id'], $data['project_id']); }
        if (!Auth::isSA() && empty($data['sold_by'])) $data['sold_by'] = Auth::id();
        if (!empty($data['sold_by'])) $data['branch_id'] = val("SELECT branch_id FROM users WHERE id=?", [$data['sold_by']]);
        return $data; },
    'after_save' => function ($id, $data, $old) { if (!$old) Bookings::onCreated($id); },
    'row_can_delete' => fn($r) => false,
    'row_can_edit' => fn($r) => $r['status'] !== 'Cancelled',
    'actions' => [
        ['label' => 'Collection / Payments', 'url' => 'index.php?p=collections&a=detail&id={id}', 'perm' => 'collections', 'action' => 'view'],
        ['label' => 'Cancel Booking', 'url' => 'index.php?p=bookings&a=cancel&id={id}', 'perm' => 'bookings', 'action' => 'edit', 'modal' => 'cancelModal', 'when' => fn($r) => $r['status'] === 'Booked'],
    ],
];

/* ------------------------------ EMPLOYEES ------------------------------ */
$M['employees'] = [
    'title' => 'Employees', 'title_one' => 'Employee', 'table' => 'users', 'label_field' => 'full_name', 'perm' => 'employees', 'import_key' => ['email'],
    'scope' => function () { $a = Auth::actor(); if (!$a) return ['1=0', []]; if ($a['type'] === 'SA') return ['1=1', []];
        if ($a['type'] === 'SE') return ['t.id=' . (int)$a['id'], []]; $ids = array_filter(Rbac::visibleUserIds('view_profile')); return ['t.id IN (' . implode(',', array_map('intval', $ids)) . ')', []]; },
    'fields' => [
        ['name' => 'employee_code', 'label' => 'Employee ID (auto)', 'readonly' => true, 'list' => true, 'search' => true, 'import' => false],
        ['name' => 'full_name', 'label' => 'Employee Name', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'phone', 'label' => 'Mobile Number', 'type' => 'mobile', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'department', 'label' => 'Department', 'list' => true, 'filter' => true],
        ['name' => 'designation', 'label' => 'Designation', 'list' => true],
        ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => ['Branch Manager' => 'Branch Manager (BM)', 'Sales Executive' => 'Sales Executive (SE)'], 'required' => true, 'list' => true, 'filter' => true],
        ['name' => 'manager_id', 'label' => 'Team Leader (Branch Manager)', 'type' => 'lookup', 'lookup' => ['table' => 'users', 'id' => 'id', 'label' => "CONCAT(full_name, ' (', IF(role='Branch Manager','BM','SE'), ') - ', COALESCE(phone,''))", 'where' => "role='Branch Manager' AND is_deleted=0"], 'list' => true, 'filter' => true],
        ['name' => 'joining_date', 'label' => 'Joining Date', 'type' => 'date', 'list' => true],
        ['name' => 'branch_id', 'label' => 'Branch / Office', 'type' => 'lookup', 'lookup' => ['table' => 'branches', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0'], 'list' => true, 'filter' => true],
        ['name' => 'username', 'label' => 'Username'],
        ['name' => 'password', 'label' => 'Password (leave blank to keep)', 'form' => true, 'hide_view' => true],
        ['name' => 'attendance_mode', 'label' => 'Attendance Mode', 'type' => 'select', 'options' => ['geofence' => 'Office geofence only', 'free' => 'Free (WFH / field allowed)'], 'default' => 'geofence'],
        ['name' => 'account_status', 'label' => 'Employee Status', 'type' => 'select', 'options' => ['active' => 'Active', 'inactive' => 'Inactive', 'blocked' => 'Blocked'], 'default' => 'active', 'list' => true, 'filter' => true, 'badge' => true],
        ['name' => 'profile_image', 'label' => 'Profile Image', 'type' => 'image', 'import' => false, 'hide_view' => false],
    ],
    'validate' => function ($data, $old) {
        if (!$old && empty($data['password'])) return 'Password is required for a new employee';
        if (!empty($data['password']) && strlen($data['password']) < 6) return 'Password must be at least 6 characters';
        $id = (int)($old['id'] ?? 0);
        if (!empty($data['email']) && (int)val("SELECT COUNT(*) FROM users WHERE email=? AND is_deleted=0 AND id<>?", [$data['email'], $id])) return 'This email is already used by another employee';
        if (!empty($data['username']) && (int)val("SELECT COUNT(*) FROM users WHERE username=? AND is_deleted=0 AND id<>?", [$data['username'], $id])) return 'This username is already taken';
        return null; },
    'before_save' => function ($data, $old) {
        if (!empty($data['password'])) $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT); else unset($data['password']);
        if (empty($data['username']) && !empty($data['email'])) $data['username'] = strtolower(explode('@', $data['email'])[0]);
        if (!$old) { $data['status'] = 'Approve'; $data['last_login'] = '1970-01-01 00:00:00'; }
        if (($data['account_status'] ?? '') === 'blocked' && empty($old['blocked_until'])) $data['blocked_until'] = null;
        if (($data['role'] ?? '') === 'Branch Manager') $data['manager_id'] = null;
        return $data; },
    'after_save' => function ($id, $data, $old) {
        if (!$old) { q("UPDATE users SET employee_code=CONCAT('EMP-',YEAR(NOW()),'-',LPAD(id,4,'0')) WHERE id=? AND (employee_code IS NULL OR employee_code='')", [$id]); }
        if ($old && ($data['role'] ?? '') !== ($old['role'] ?? '') ) Activity::log('employees', 'change_role', $id, $data['full_name'] ?? '', $old['role'], $data['role']);
        if (($data['role'] ?? '') === 'Branch Manager' && !val("SELECT COUNT(*) FROM bm_team_permissions WHERE bm_id=?", [$id])) { /* new BM: no team access until Super Admin grants it */ } },
    'row_can_delete' => fn($r) => Auth::isSA() && (int)$r['id'] !== 0,
    'row_can_edit' => fn($r) => Auth::isSA() || Rbac::can('employees', 'edit'),
    'actions' => [
        ['label' => 'Activate', 'url' => 'index.php?p=user_action&do=activate&id={id}', 'post' => true, 'perm' => 'permissions', 'action' => 'edit', 'when' => fn($r) => $r['account_status'] !== 'active'],
        ['label' => 'Deactivate', 'url' => 'index.php?p=user_action&do=deactivate&id={id}', 'post' => true, 'confirm' => 'Deactivate this employee? Their history is kept.', 'perm' => 'permissions', 'action' => 'edit', 'when' => fn($r) => $r['account_status'] === 'active'],
        ['label' => 'Block 24 hours', 'url' => 'index.php?p=user_action&do=block&id={id}', 'post' => true, 'confirm' => 'Temporarily block this user for 24 hours?', 'perm' => 'permissions', 'action' => 'edit', 'when' => fn($r) => $r['account_status'] === 'active'],
        ['label' => 'Reset Password', 'url' => '#', 'modal' => 'resetModal', 'perm' => 'permissions', 'action' => 'edit'],
        ['label' => 'Permissions', 'url' => 'index.php?p=permissions&user_id={id}', 'perm' => 'permissions', 'action' => 'view'],
        ['label' => 'Login Dashboard', 'url' => 'index.php?p=view_as&id={id}', 'target' => '_blank', 'perm' => 'permissions', 'action' => 'edit', 'when' => fn($r) => (int)$r['id'] > 0],
    ],
];

/* ------------------------------ HR MASTERS ------------------------------ */
$M['shifts'] = ['title' => 'Shifts', 'title_one' => 'Shift', 'table' => 'shifts', 'perm' => 'attendance', 'label_field' => 'name', 'unique' => [['name']],
    'fields' => [['name' => 'name', 'label' => 'Shift Name', 'required' => true, 'list' => true], ['name' => 'start_time', 'label' => 'Start Time', 'type' => 'time', 'required' => true, 'list' => true],
        ['name' => 'end_time', 'label' => 'End Time', 'type' => 'time', 'required' => true, 'list' => true], ['name' => 'grace_minutes', 'label' => 'Grace Minutes', 'type' => 'number', 'list' => true, 'default' => 15],
        ['name' => 'half_day_hours', 'label' => 'Half-day hours', 'type' => 'number', 'default' => 4.5], ['name' => 'full_day_hours', 'label' => 'Full-day hours', 'type' => 'number', 'default' => 8],
        ['name' => 'weekly_off', 'label' => 'Weekly off (ISO days, 7=Sun, e.g. 7 or 6,7)', 'default' => '7', 'list' => true]]];

$M['holidays'] = ['title' => 'Holidays', 'title_one' => 'Holiday', 'table' => 'holidays', 'perm' => 'attendance', 'soft' => false, 'order' => 't.holiday_date DESC', 'label_field' => 'title',
    'fields' => [['name' => 'holiday_date', 'label' => 'Date', 'type' => 'date', 'required' => true, 'list' => true, 'filter' => true], ['name' => 'title', 'label' => 'Holiday', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'branch_id', 'label' => 'Branch (blank = all)', 'type' => 'lookup', 'lookup' => ['table' => 'branches', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0'], 'list' => true]]];

$M['branches'] = ['title' => 'Branches', 'title_one' => 'Branch', 'table' => 'branches', 'perm' => 'branches', 'label_field' => 'name', 'unique' => [['code']], 'import_key' => ['code'],
    'fields' => [['name' => 'code', 'label' => 'Branch Code', 'required' => true, 'list' => true, 'search' => true], ['name' => 'name', 'label' => 'Branch Name', 'required' => true, 'list' => true, 'search' => true],
        ['name' => 'city', 'label' => 'City', 'list' => true], ['name' => 'phone', 'label' => 'Phone', 'type' => 'mobile', 'list' => true],
        ['name' => 'manager_id', 'label' => 'Branch Manager', 'type' => 'lookup', 'lookup' => ['table' => 'users', 'id' => 'id', 'label' => "CONCAT(full_name, ' (', IF(role='Branch Manager','BM','SE'), ') - ', COALESCE(phone,''))", 'where' => "role='Branch Manager' AND is_deleted=0"], 'list' => true],
        ['name' => 'address', 'label' => 'Address', 'type' => 'textarea'],
        ['name' => 'is_active', 'label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '1', 'list' => true]],
    'actions' => [['label' => 'Branch Dashboard', 'url' => 'index.php?p=dashboard&branch={id}', 'perm' => 'dashboard', 'action' => 'view']],
    'before_delete' => function ($r) { if ((int)$r['id'] === 1) return 'The head-office branch cannot be deleted.'; if ((int)val("SELECT COUNT(*) FROM users WHERE branch_id=? AND is_deleted=0", [$r['id']])) return 'Move the employees of this branch first.'; return null; }];

$M['incentive_rules'] = ['title' => 'Incentive Rules', 'title_one' => 'Incentive Rule', 'table' => 'incentive_rules', 'perm' => 'hrm', 'soft' => false, 'label_field' => 'name',
    'fields' => [['name' => 'name', 'label' => 'Rule Name', 'required' => true, 'list' => true], ['name' => 'metric', 'label' => 'Based on', 'type' => 'select', 'options' => ['bookings' => 'No. of bookings', 'revenue' => 'Booking value (revenue)', 'collection' => 'Collection received', 'site_visits' => 'Completed site visits'], 'required' => true, 'list' => true],
        ['name' => 'calc_type', 'label' => 'Calculation', 'type' => 'select', 'options' => ['percent' => 'Percent of value', 'fixed' => 'Fixed amount per unit'], 'required' => true, 'list' => true],
        ['name' => 'min_value', 'label' => 'Minimum value to qualify', 'type' => 'number', 'list' => true, 'default' => 0], ['name' => 'rate', 'label' => 'Rate (% or amount)', 'type' => 'number', 'required' => true, 'list' => true],
        ['name' => 'role', 'label' => 'Applies to', 'type' => 'select', 'options' => ['SE' => 'Sales Executive', 'BM' => 'Branch Manager'], 'list' => true],
        ['name' => 'is_active', 'label' => 'Active', 'type' => 'select', 'options' => ['1' => 'Yes', '0' => 'No'], 'default' => '1', 'list' => true]]];

/* ------------------------------ LEADS (one common form for SA / BM / SE = old CRM Add Lead) ------------------------------ */
$lf = [['name' => 'lead_uid', 'label' => 'Lead ID', 'form' => false, 'import' => false, 'list' => true, 'html' => fn($r) => '<a href="' . e(url('leads', ['a' => 'view', 'id' => $r['id']])) . '">' . e($r['lead_uid'] ?? ('LD-' . str_pad((string)$r['id'], 6, '0', STR_PAD_LEFT))) . '</a>'],
       ['name' => 'added_via', 'label' => 'Added Via', 'form' => false, 'import' => false, 'list' => true, 'html' => fn($r) => $r['origin'] === 'api' ? '<span class="bdg info">' . e($r['resource'] ?: 'API') . '</span>' : '<span class="bdg ok">Self Added</span>' . ($r['creator_name'] ? '<br><small class="muted">' . e($r['creator_name']) . '</small>' : '')]];
foreach (Leads::formFields() as $ff) {
    [$n, $lab, $type, $req] = $ff; $m = $ff[4] ?? null;
    $t = ['text' => 'text', 'email' => 'email', 'tel10' => 'mobile', 'select' => 'select', 'locality' => 'select', 'textarea' => 'textarea'][$type];
    $lf[] = ['name' => $n, 'label' => $lab, 'type' => $t, 'required' => $req, 'master' => $m, 'with_used' => in_array($n, ['lead_source', 'city', 'project_name'], true),
        'list' => in_array($n, ['full_name', 'phone', 'lead_source', 'city', 'project_name', 'lead_status'], true), 'search' => in_array($n, ['full_name', 'phone', 'email', 'project_name', 'locality', 'remark', 'budget'], true),
        'filter' => in_array($n, ['lead_source', 'city', 'locality', 'property', 'property_type', 'possession_time', 'project_name', 'lead_status'], true), 'badge' => $n === 'lead_status', 'full' => $n === 'remark'];
}
array_splice($lf, 2, 0, [['name' => 'assigned_to', 'label' => 'Assigned To', 'form' => false, 'import' => false, 'list' => true], ['name' => 'transfer_info', 'label' => 'Transferred By', 'form' => false, 'import' => false, 'list' => true, 'html' => function ($r) { if (empty($r['transfer_info'])) return '<span class="muted">-</span>'; [$by, $from, $at] = array_pad(explode('|', $r['transfer_info']), 3, ''); return '<i class="fa-solid fa-right-left"></i> <b>' . e($by) . '</b>' . ($from !== '' ? '<small>from ' . e($from) . '</small>' : '') . '<small class="muted">' . e($at) . '</small>'; }]]);
$lf[] = ['name' => 'created_at', 'label' => 'Created On', 'type' => 'datetime', 'form' => false, 'import' => false, 'list' => true, 'filter' => true];
$M['leads'] = [
    'title' => 'Leads', 'title_one' => 'Lead', 'table' => 'crm_leads', 'label_field' => 'full_name', 'perm' => 'leads', 'bulk' => true, 'import_key' => ['phone'], 'order' => 't.id DESC',
    'select' => "t.*, (SELECT GROUP_CONCAT(u.full_name SEPARATOR ', ') FROM lead_assignments la JOIN users u ON u.id=la.user_id WHERE la.lead_id=t.id) AS assigned_to, (SELECT u2.full_name FROM users u2 WHERE u2.id=t.created_by) AS creator_name, (SELECT CONCAT(h.assigned_by_name, ' (', h.assigned_by_type, ')|', IFNULL(h.previous_user_name,''), '|', DATE_FORMAT(h.created_at,'%d %b %H:%i')) FROM lead_assignment_history h WHERE h.lead_id=t.id AND h.mode IN ('transfer','reassign') ORDER BY h.id DESC LIMIT 1) AS transfer_info",
    'scope' => function () { [$w, $p] = Leads::scope('t', getv('tab', 'assigned')); return [$w, $p]; },
    'fields' => $lf,
    'extra_filters' => function ($s) { $w = []; $p = [];
        $via = (string)($s['via'] ?? ''); if ($via === 'self') $w[] = "t.origin<>'api'"; elseif ($via !== '') { $w[] = "(t.origin='api' AND t.resource=?)"; $p[] = $via; }
        if (!empty($s['assigned']) && ctype_digit((string)$s['assigned'])) { $w[] = 'EXISTS (SELECT 1 FROM lead_assignments za WHERE za.lead_id=t.id AND za.user_id=?)'; $p[] = (int)$s['assigned']; }
        if (!empty($s['status_group']) && $s['status_group'] === 'actionable') $w[] = "t.lead_status IN (SELECT status_name FROM leads_status WHERE is_actionable=1)";
        if (!empty($s['nostatus'])) $w[] = "(t.lead_status='' OR t.lead_status IS NULL)";
        return [implode(' AND ', $w), $p]; },
    'toolbar_extra' => function () { $h = '<div class="fg"><label>Added Via</label><select class="inp" name="via"><option value="">-- All --</option><option value="self"' . (getv('via') === 'self' ? ' selected' : '') . '>Self Added</option>'; foreach (rows("SELECT DISTINCT name FROM api_integrations WHERE is_deleted=0 ORDER BY name") as $r) $h .= '<option' . (getv('via') === $r['name'] ? ' selected' : '') . '>' . e($r['name']) . '</option>'; $h .= '</select></div>';
        $h .= '<div class="fg"><label>Assigned To</label><select class="inp" name="assigned"><option value="">-- All --</option>'; foreach (scoped_users("status='Approve'") as $u) $h .= '<option value="' . (int)$u['id'] . '"' . ((int)getv('assigned') === (int)$u['id'] ? ' selected' : '') . '>' . e(ulabel($u)) . '</option>'; return $h . '</select></div>'; },
    'can_update' => fn($id) => Auth::isSA() || Leads::canSee((int)$id),
    'find_existing' => function ($d) { $p = Leads::normPhone((string)($d['phone'] ?? '')); return strlen($p) >= 7 ? val("SELECT id FROM crm_leads WHERE phone10=? AND is_deleted=0 LIMIT 1", [$p]) : null; },
    'import_apply' => function ($d, $existing) {
        $a = Auth::actor(); unset($d['assigned_to']); if (isset($d['phone'])) $d['phone'] = Leads::normPhone((string)$d['phone']);
        if (!empty($d['lead_status'])) $d['lead_status_id'] = ((int)val("SELECT id FROM leads_status WHERE status_name=? LIMIT 1", [$d['lead_status']])) ?: null;
        if ($existing) { $old = row("SELECT * FROM crm_leads WHERE id=?", [$existing]); [$o, $n] = Activity::diff($old, $d); db_update('crm_leads', $d, 'id=?', [$existing]); if ($n) Activity::log('leads', 'edit', $existing, $d['full_name'] ?? '', $o, $n); return true; }
        $isSA = $a['type'] === 'SA'; $d += ['origin' => 'self', 'created_by' => $isSA ? null : $a['id'], 'created_by_role' => $a['type'], 'assign_state' => $isSA ? 'assigned' : 'pending_review', 'branch_id' => $a['branch_id'] ?: 1];
        $d['lead_status'] = $d['lead_status'] ?? ''; $id = db_insert('crm_leads', $d); if ($id) Activity::log('leads', 'create', $id, $d['full_name'] ?? '', null, ['via' => 'excel']); return $id > 0; },
    'row_can_edit' => fn($r) => true,
    'actions' => [
        ['label' => 'Assign / Transfer', 'url' => '#', 'modal' => 'assignModal', 'perm' => 'lead_assignment', 'action' => 'assign'],
        ['label' => 'Assignment History', 'url' => 'index.php?p=assign_history&lead_id={id}', 'perm' => 'lead_assignment', 'action' => 'view'],
        ['label' => 'Add Remark', 'url' => '#', 'modal' => 'remarkModal', 'perm' => 'leads', 'action' => 'edit'],
    ],
];

/* ------------------------------ PROPERTIES (old Add Sale / Rental property) ------------------------------ */
$propBase = fn($rental) => [
    ['name' => 'name', 'label' => 'Owner / Contact Name', 'required' => true, 'list' => true, 'search' => true], ['name' => 'mobile', 'label' => 'Mobile', 'type' => 'mobile', 'required' => true, 'list' => true, 'search' => true],
    ['name' => 'country_code', 'label' => 'Country Code', 'default' => '+91'], ['name' => 'developer', 'label' => 'Developer / Builder', 'search' => true],
    ['name' => 'project', 'label' => 'Project', 'type' => 'select', 'master' => 'project', 'list' => true, 'filter' => true, 'search' => true],
    ['name' => 'city', 'label' => 'City', 'type' => 'select', 'master' => 'city', 'with_used' => true, 'list' => true, 'filter' => true], ['name' => 'pincode', 'label' => 'Pincode'],
    ['name' => 'property', 'label' => 'Lead Type / Category', 'type' => 'select', 'master' => 'lead_type', 'list' => true], ['name' => 'property_type', 'label' => 'Property Type', 'type' => 'select', 'master' => 'property_type', 'list' => true, 'filter' => true],
    ['name' => 'typology', 'label' => 'Typology', 'type' => 'select', 'master' => 'typology', 'list' => true, 'filter' => true],
];
$M['sale_properties'] = [
    'title' => 'Sale Properties', 'title_one' => 'Sale Property', 'table' => 'sale_properties', 'perm' => 'properties', 'label_field' => 'project', 'created_by' => false, 'order' => 't.id DESC',
    'scope' => function () { $a = Auth::actor(); if (!$a) return ['1=0', []]; if ($a['type'] === 'SA') return ['1=1', []]; $ids = $a['type'] === 'BM' ? Rbac::visibleUserIds('view_leads') : [$a['id']]; return ['t.user_id IN (' . implode(',', array_map('intval', $ids)) . ')', []]; },
    'fields' => array_merge($propBase(false), [
        ['name' => 'possession_type', 'label' => 'Possession Type', 'type' => 'select', 'master' => 'possession_type'], ['name' => 'possession_time', 'label' => 'Possession Time', 'type' => 'select', 'master' => 'possession'],
        ['name' => 'budget', 'label' => 'Budget / Price', 'list' => true], ['name' => 'location', 'label' => 'Location'], ['name' => 'unit_number', 'label' => 'Unit Number'],
        ['name' => 'area_size', 'label' => 'Area Size', 'type' => 'number'], ['name' => 'area_unit', 'label' => 'Area Unit', 'type' => 'select', 'master' => 'area_unit'], ['name' => 'land_area', 'label' => 'Land Area'],
        ['name' => 'rera_number', 'label' => 'RERA Number'], ['name' => 'facing', 'label' => 'Facing', 'type' => 'select', 'master' => 'facing'], ['name' => 'amenities', 'label' => 'Amenities', 'type' => 'textarea'],
        ['name' => 'lead_status', 'label' => 'Status', 'type' => 'select', 'master' => 'status', 'list' => true, 'filter' => true], ['name' => 'remark', 'label' => 'Remark', 'type' => 'textarea'],
        ['name' => 'thumbnail', 'label' => 'Thumbnail', 'type' => 'image', 'import' => false], ['name' => 'created_at', 'label' => 'Added On', 'type' => 'datetime', 'form' => false, 'import' => false, 'list' => true]]),
    'before_save' => function ($d, $old) { if (!$old) $d['user_id'] = Auth::isSA() ? 0 : Auth::id(); return $d; },
];
$M['rental_properties'] = [
    'title' => 'Rental Properties', 'title_one' => 'Rental Property', 'table' => 'rental_properties', 'perm' => 'properties', 'label_field' => 'project', 'order' => 't.id DESC', 'scope' => $M['sale_properties']['scope'],
    'fields' => array_merge($propBase(true), [
        ['name' => 'furnished', 'label' => 'Furnishing', 'type' => 'select', 'master' => 'furnishing'], ['name' => 'monthly_rent', 'label' => 'Monthly Rent', 'list' => true], ['name' => 'deposit_amount', 'label' => 'Deposit Amount'],
        ['name' => 'rent_increment', 'label' => 'Rent Increment'], ['name' => 'society_maintenance', 'label' => 'Society Maintenance'], ['name' => 'property_maintenance', 'label' => 'Property Maintenance'],
        ['name' => 'parking', 'label' => 'Parking'], ['name' => 'tenure', 'label' => 'Tenure'], ['name' => 'lockin_period', 'label' => 'Lock-in Period'], ['name' => 'lease_start', 'label' => 'Lease Start', 'type' => 'date'],
        ['name' => 'locality', 'label' => 'Locality', 'type' => 'select', 'master' => 'locality'], ['name' => 'unit_number', 'label' => 'Unit Number'], ['name' => 'area_size', 'label' => 'Area Size', 'type' => 'number'],
        ['name' => 'area_unit', 'label' => 'Area Unit', 'type' => 'select', 'master' => 'area_unit'], ['name' => 'land_area', 'label' => 'Land Area'], ['name' => 'rera_number', 'label' => 'RERA Number'],
        ['name' => 'facing', 'label' => 'Facing', 'type' => 'select', 'master' => 'facing'], ['name' => 'about', 'label' => 'About', 'type' => 'textarea'],
        ['name' => 'lead_status', 'label' => 'Status', 'type' => 'select', 'master' => 'status', 'list' => true, 'filter' => true], ['name' => 'remark', 'label' => 'Remark', 'type' => 'textarea'],
        ['name' => 'thumbnail', 'label' => 'Thumbnail', 'type' => 'image', 'import' => false], ['name' => 'created_at', 'label' => 'Added On', 'type' => 'datetime', 'form' => false, 'import' => false, 'list' => true]]),
    'before_save' => $M['sale_properties']['before_save'],
];
$M['attendance_locations'] = ['title' => 'Attendance Locations', 'title_one' => 'Location', 'table' => 'attendance_locations', 'perm' => 'attendance_locations', 'label_field' => 'location_name', 'soft' => true, 'unique' => [['location_name']],
    'fields' => [['name' => 'location_name', 'label' => 'Location Name', 'required' => true, 'list' => true, 'search' => true], ['name' => 'area_name', 'label' => 'Area / Zone', 'type' => 'select', 'master' => 'zone', 'list' => true],
        ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'list' => true], ['name' => 'latitude', 'label' => 'Latitude', 'type' => 'number', 'required' => true, 'list' => true], ['name' => 'longitude', 'label' => 'Longitude', 'type' => 'number', 'required' => true, 'list' => true],
        ['name' => 'radius_meters', 'label' => 'Allowed radius (meters)', 'type' => 'number', 'required' => true, 'list' => true, 'default' => 100],
        ['name' => 'branch_id', 'label' => 'Branch', 'type' => 'lookup', 'lookup' => ['table' => 'branches', 'id' => 'id', 'label' => 'name', 'where' => 'is_deleted=0']],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['Active' => 'Active', 'Inactive' => 'Inactive'], 'default' => 'Active', 'list' => true, 'filter' => true, 'badge' => true]],
    'form_intro' => function ($r) { return '<div class="alert info" style="margin-bottom:10px"><b>Set the exact office location</b> - employees can punch attendance only inside the radius around this pin.<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:6px;align-items:center"><button type="button" class="btn sm" id="geoHere">Use my current location</button><input class="inp" id="gmUrl" style="max-width:420px" placeholder="...or paste a Google Maps link here (Share &rarr; Copy link)"><button type="button" class="btn sm sec" id="gmParse">Read link</button><a class="btn sm sec" target="_blank" rel="noopener" href="https://www.google.com/maps">Open Google Maps</a></div><iframe id="gmFrame" style="width:100%;height:240px;border:1px solid var(--line);margin-top:8px;display:none" loading="lazy"></iframe></div>'
        . '<script>(function(){var la=document.querySelector("[name=latitude]"),lo=document.querySelector("[name=longitude]"),fr=document.getElementById("gmFrame");function show(){if(la.value&&lo.value){fr.style.display="block";fr.src="https://maps.google.com/maps?q="+la.value+","+lo.value+"&z=17&output=embed"}}la.addEventListener("change",show);lo.addEventListener("change",show);show();'
        . 'document.getElementById("geoHere").onclick=function(){navigator.geolocation.getCurrentPosition(function(p){la.value=p.coords.latitude.toFixed(7);lo.value=p.coords.longitude.toFixed(7);show()},function(e){alert("Location error: "+e.message)},{enableHighAccuracy:true,timeout:20000})};'
        . 'document.getElementById("gmParse").onclick=function(){var u=document.getElementById("gmUrl").value,m=u.match(/@(-?\\d+\\.\\d+),(-?\\d+\\.\\d+)/)||u.match(/[?&](?:q|ll|query)=(-?\\d+\\.\\d+),(-?\\d+\\.\\d+)/)||u.match(/!3d(-?\\d+\\.\\d+)!4d(-?\\d+\\.\\d+)/);if(!m){alert("Could not find coordinates in this link. Open the place in Google Maps, copy the full link from the address bar.");return}la.value=m[1];lo.value=m[2];show()}})()</script>'; },
    'validate' => function ($d, $o) { $la = (float)($d['latitude'] ?? 0); $lo = (float)($d['longitude'] ?? 0); if ($la < -90 || $la > 90 || $lo < -180 || $lo > 180) return 'Latitude / longitude out of range'; if ((int)($d['radius_meters'] ?? 0) < 10) return 'Radius must be at least 10 meters'; return null; }];

$MM = ['projects' => ['status' => 'project_status', 'city' => ['city', true]], 'inventory' => ['property_type' => 'property_category', 'configuration' => 'typology', 'area_unit' => 'area_unit', 'facing' => 'facing', 'furnishing' => 'furnishing'],
       'bookings' => ['payment_mode' => 'payment_mode'], 'employees' => ['department' => 'department', 'designation' => 'designation'],
       'calling_data' => ['project' => ['project', true], 'lead_source' => ['source', true], 'location' => ['city', true]], 'site_visits' => [], 'followups' => []];
foreach ($MM as $mod => $map) foreach ($M[$mod]['fields'] as &$f) { if (isset($map[$f['name']])) { $m = $map[$f['name']]; $f['type'] = 'select'; $f['master'] = is_array($m) ? $m[0] : $m; $f['with_used'] = is_array($m); unset($f['options']); } } unset($f);
return $M;

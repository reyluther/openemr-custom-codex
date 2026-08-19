# Clinic locations and staff assignments

Each qsystem3 location maps uniquely to an active OpenEMR service facility by
`openemr_facility_id`. OpenEMR owns the facility identity; qsystem3 owns queue
configuration and role assignments. There is intentionally no foreign key into
the OpenEMR-owned `facility` table, so runtime validation fails closed if a
mapped facility is removed or ceases to be a service location.

Providers and secretaries may each have active assignments at multiple
facilities, and each facility may have multiple providers and secretaries.

OpenEMR ACLs define **what** staff may do. Active `qsystem3_user_locations` rows define **where** they may do it. Both checks are required on every request; deactivation therefore takes effect on the next request.

## Location administration

Users with `qsystem3/access` and `qsystem3/audit` can open `/qsystem3/admin/locations`. Location codes are stable and unique. Display name, description, order, and active state remain editable. Locations and assignments are never deleted through this interface. Optimistic versions reject stale or repeated submissions, and each successful mutation writes a minimal `qsystem3_admin_audit` event.

An unassignment marks the active row inactive and records its administrator and time. Reassignment creates a new active row so prior service intervals remain intact. A generated unique active-identity key prevents two simultaneous active rows for the same username, location, and role.

## Location selection and isolation

- No active assignments: show a safe no-clinic state.
- One active assignment: select it automatically.
- Multiple active assignments: require a session-only selector; validate it against current active assignments on every request.

Secretary dashboard, queue, pending-registration, patient-summary queue context, and patient-access audit are scoped to the selected location. A patient may be searched in more than one authorized clinic context, but qsystem3 queue/history data and the access-audit location always use the selected clinic. Patient identity data remains owned by OpenEMR and is not duplicated per clinic.

Provider queue code must call `ProviderQueueScope`: the authenticated username must resolve to the same active authorized calendar provider ID, have `qsystem3/access` and `qsystem3/provider_queue`, have an active provider assignment at the selected location, and own the requested queue entry at that location. Browser provider, location, entry, URL, and POST values are never sufficient authority.

## Adding staff and clinics

Future clinics are added in the administration interface; no source edit or migration is needed.

For a secretary, create or identify an individual active non-provider/non-calendar OpenEMR account, grant the approved secretary functional groups, verify functional permissions, assign one or more clinics, and verify isolation. The location assignment does not grant native demographics, billing, notes, prescriptions, laboratory, document, or encounter permissions.

For a doctor, create or identify an active authorized provider with calendar configuration, add the account to QSystem Doctors, assign clinics in the administration interface, and verify both provider ownership and clinic isolation. No per-clinic ACL group or source edit is used.

Initial LAB setup is performed idempotently with:

```sh
php qsystem3/tools/setup_initial_locations.php --dry-run
php qsystem3/tools/setup_initial_locations.php --apply
```

The setup tool contains setup data only; runtime authorization always reads the database assignments.

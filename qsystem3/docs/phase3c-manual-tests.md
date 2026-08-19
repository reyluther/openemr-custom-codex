# Phase 3C doctor queue acceptance

Test separately as Ryan and Jop at both DVMC Bone and Joints Clinic and San Mateo Multicare. Confirm the clinic selector never mixes rows, Call Next leaves only one current patient, No Response and Requeue preserve the same queue ID, Lab/X-ray and ASC forms require confirmation details, completion removes the active entry without deleting history, history stays provider/location scoped, and Open Patient Record opens OpenEMR demographics without creating an encounter.

Confirm Jona, dvmcradio, and an unauthenticated browser receive 403 responses. Changing queue IDs, versions, or location IDs must not expose or mutate another provider/location entry. Stale and double submissions must show safe errors.

LAB queues are intentionally empty. For an explicitly created disposable database whose name starts with `qsystem3_test_`, apply migrations 001–004 and run:

```sh
QSYSTEM3_TEST_DB=qsystem3_test_<unique> php qsystem3/tools/doctor_test_fixture.php --apply
QSYSTEM3_TEST_DB=qsystem3_test_<unique> php qsystem3/tools/doctor_test_fixture.php --cleanup
```

The CLI-only tool refuses other database names, prints every inserted queue ID, tags rows with `phase3c-explicit-fixture`, and removes its queue events, ASC items, and queue rows during cleanup. It never inserts OpenEMR patient or encounter rows. Do not execute it against LAB or production.

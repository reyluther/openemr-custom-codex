# Infrastructure Notes

`OpenEmrDatabaseConnection` deliberately returns OpenEMR's configured `$GLOBALS['adodb']['db']` connection. Do not add credentials, a second DSN, or a fallback host here.

Repository implementations added in later phases must:

- use prepared statements;
- validate OpenEMR patient/provider references at the service boundary;
- use transactions and row locking/version checks for transitions;
- write the queue event in the same transaction as the state change;
- translate duplicate-key conflicts into a user-safe duplicate message.

# Checkout & inventory consistency

Status: **frozen** for core path — Order + Inventory & Fulfilment freezes.

Summary: no reserve on cart; validate at start; atomic reserve on confirm; 10m TTL; commit on pay success; release on fail; late pay re-check; MySQL SoT; parent/suborders.

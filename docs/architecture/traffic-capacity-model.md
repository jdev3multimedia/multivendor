# Traffic & capacity model (planning targets)

**Frozen planning baseline** (not measured capacity): `ARCHITECTURE_DECISIONS_FROZEN.md` §1.

| Metric | Launch | Growth | High scale |
|--------|--------|--------|------------|
| Active stores | 1,000 | 3,000 | 5,000+ |
| Concurrent customers | 2,000 | 10,000 | 25,000+ |
| Peak API req/s | 300 | 1,000 | 3,000+ |
| Peak orders/min | 100 | 300 | 1,000+ |
| Catalogue | 1M | 3M | 10M+ |
| Peak search req/s | 100 | 400 | 1,000+ |

Attach k6 reports under `docs/testing/` when available. Never present these rows as proven production capacity.

# Graph Report - dps-printer  (2026-12-30)

## Corpus Check
- 127 files · ~41,268 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 6 file(s) not represented in the graph (top: (none) 6)

## Summary
- 599 nodes · 806 edges · 109 communities (15 shown, 94 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 15 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `3064b795`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- Printer_model
- Printer
- release-please.yml
- 1.0.0 (2026-12-30)
- release-please-config.json
- MY_Model
- Printer_model
- MY_Controller
- print-batch-worker.js
- .access_denied
- Sptjm_model
- .__construct
- Sptjm
- generate_batch.php
- Sptjm_letter
- Print_batch_jobs
- .batch_json
- certificate_editor.js
- Config
- _panduan_worker.php
- 🥋 DPS Printer
- qrcode.min.js
- Auth
- Id_card_layout_library
- setup-permissions.sh
- connect
- Peserta_tanding
- Certificate_snapshot
- Config_form_library
- MY_Security
- attachGenerateHandler
- sptjm-layout.js
- manual_print.php
- pdf_print.php
- CLAUDE.md

## God Nodes (most connected - your core abstractions)
1. `Printer` - 36 edges
2. `Printer_model` - 30 edges
3. `Sptjm` - 26 edges
4. `MY_Controller` - 26 edges
5. `Print_batch_jobs` - 25 edges
6. `Sptjm_model` - 21 edges
7. `MY_Model` - 15 edges
8. `Kelompok_peserta_seni_model` - 13 edges
9. `renderProperties()` - 10 edges
10. `Perolehan_medali_seni_model` - 9 edges

## Surprising Connections (you probably didn't know these)
- `Printer` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Printer.php → application/core/MY_Controller.php
- `Perolehan_medali_seni` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Perolehan_medali_seni.php → application/core/MY_Controller.php
- `Perolehan_medali_tanding` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Perolehan_medali_tanding.php → application/core/MY_Controller.php
- `Official` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Official.php → application/core/MY_Controller.php
- `Peserta_seni` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Peserta_seni.php → application/core/MY_Controller.php

## Import Cycles
- None detected.

## Communities (109 total, 94 thin omitted)

### Community 2 - "release-please.yml"
Cohesion: 0.08
Nodes (23): GH_TOKEN, PR, jobs, release-please, name, on, push, permissions (+15 more)

### Community 4 - "1.0.0 (2026-12-30)"
Cohesion: 0.18
Nodes (10): 1.0.0 (2026-12-30), [1.1.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.0.0...v1.1.0) (2026-12-30), [1.2.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.1.0...v1.2.0) (2026-12-30), [1.3.0](https://github.com/digitalpencaksilat/dps-printer/compare/v1.2.0...v1.3.0) (2026-12-30), Bug Fixes, Changelog, Features, Features (+2 more)

### Community 5 - "release-please-config.json"
Cohesion: 0.50
Nodes (3): include-component-in-tag, packages, $schema

### Community 6 - "MY_Model"
Cohesion: 0.05
Nodes (6): MY_Model, Kelompok_peserta_seni_model, Perolehan_medali_seni_model, Perolehan_medali_tanding_model, Peserta_seni_model, Peserta_tanding_model

### Community 7 - "Printer_model"
Cohesion: 0.10
Nodes (5): Resources_model, Peserta_tanding_model_simple, Services_model, User_admin_model, Print_layout_model

### Community 10 - "print-batch-worker.js"
Cohesion: 0.07
Nodes (36): jszip, playwright, dependencies, jszip@^3.10.1, playwright@^1.49.1, description, name, private (+28 more)

### Community 12 - "Sptjm_model"
Cohesion: 0.13
Nodes (8): {closure#11}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), Sptjm_model

### Community 15 - "generate_batch.php"
Cohesion: 0.31
Nodes (12): esc(), getChecks(), getVisibleChecks(), loadBatches(), refresh(), renderBatches(), requestJson(), setVisible() (+4 more)

### Community 17 - "Print_batch_jobs"
Cohesion: 0.10
Nodes (4): Certificate_jobs, Official_certificate_jobs, Print_batch_jobs, Sptjm_jobs

### Community 18 - ".batch_json"
Cohesion: 0.48
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 19 - "certificate_editor.js"
Cohesion: 0.31
Nodes (17): apply(), applyZoom(), changed(), fitZoom(), initializePreview(), keys(), move(), parsePosition() (+9 more)

### Community 22 - "🥋 DPS Printer"
Cohesion: 0.10
Nodes (17): Aset Offline DPS Printer, Batas Mode Offline, Inventaris CDN, 🏗 Arsitektur, 🥋 DPS Printer, ✨ Fitur, 🚀 Instalasi, ⚙ Konfigurasi (+9 more)

### Community 23 - "qrcode.min.js"
Cohesion: 0.21
Nodes (5): a(), b(), d(), r(), s()

### Community 27 - "connect"
Cohesion: 0.54
Nodes (7): connect(), select(), fit(), movable(), move(), start(), sync()

### Community 36 - "sptjm-layout.js"
Cohesion: 0.46
Nodes (6): fitPreview(), pointsChanged(), setText(), updatePreview(), updateProfile(), updateText()

## Knowledge Gaps
- **94 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `MY_Controller` connect `MY_Controller` to `Printer`, `.access_denied`, `.__construct`, `Sptjm`, `.batch_json`, `Config`, `Auth`, `Peserta_tanding`, `.batch_create`?**
  _High betweenness centrality (0.031) - this node is a cross-community bridge._
- **Should `Printer_model` be split into smaller, more focused modules?**
  _Cohesion score 0.10114942528735632 - nodes in this community are weakly interconnected._
- **Why does `MY_Model` connect `MY_Model` to `Printer_model`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `Printer` be split into smaller, more focused modules?**
  _Cohesion score 0.11428571428571428 - nodes in this community are weakly interconnected._
- **Why does `Sptjm_model` connect `Sptjm_model` to `Printer_model`?**
  _High betweenness centrality (0.019) - this node is a cross-community bridge._
- **Should `release-please.yml` be split into smaller, more focused modules?**
  _Cohesion score 0.08333333333333333 - nodes in this community are weakly interconnected._
- **Should `MY_Model` be split into smaller, more focused modules?**
  _Cohesion score 0.05365402405180388 - nodes in this community are weakly interconnected._
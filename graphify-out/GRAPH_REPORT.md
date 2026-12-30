# Graph Report - dps-printer  (2026-12-30)

## Corpus Check
- 117 files · ~37,465 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 6 file(s) not represented in the graph (top: (none) 6)

## Summary
- 509 nodes · 667 edges · 97 communities (14 shown, 83 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 13 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Printer_model
- Printer
- release-please.yml
- 1.0.0 (2026-12-30)
- release-please-config.json
- MY_Model
- Printer_model
- bracket-pdf-worker.js
- Sptjm_model
- Sptjm
- Certificate_jobs
- certificate_editor.js
- 🥋 DPS Printer
- qrcode.min.js
- Auth
- Id_card_layout_library
- connect
- generate_sertifikat.php
- Certificate_snapshot
- Config_form_library
- MY_Security
- attachGenerateHandler
- sptjm-layout.js
- manual_print.php
- pdf_print.php
- CLAUDE.md

## God Nodes (most connected - your core abstractions)
1. `Printer` - 28 edges
2. `Sptjm` - 23 edges
3. `Printer_model` - 22 edges
4. `Sptjm_model` - 21 edges
5. `Certificate_jobs` - 18 edges
6. `MY_Controller` - 16 edges
7. `MY_Model` - 15 edges
8. `Kelompok_peserta_seni_model` - 13 edges
9. `renderProperties()` - 10 edges
10. `Perolehan_medali_seni_model` - 9 edges

## Surprising Connections (you probably didn't know these)
- `Sptjm` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Sptjm.php → application/core/MY_Controller.php
- `Config` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Config.php → application/core/MY_Controller.php
- `Perolehan_medali_seni` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Perolehan_medali_seni.php → application/core/MY_Controller.php
- `Perolehan_medali_tanding` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Perolehan_medali_tanding.php → application/core/MY_Controller.php
- `Peserta_seni` --inherits--> `MY_Controller`  [EXTRACTED]
  application/controllers/Peserta_seni.php → application/core/MY_Controller.php

## Import Cycles
- None detected.

## Communities (97 total, 83 thin omitted)

### Community 1 - "Printer"
Cohesion: 0.05
Nodes (11): Config, Perolehan_medali_seni, Perolehan_medali_tanding, Peserta_seni, Peserta_tanding, {closure#1}(), {closure#2}(), {closure#3}() (+3 more)

### Community 2 - "release-please.yml"
Cohesion: 0.12
Nodes (16): jobs, release-please, name, on, push, permissions, contents, issues (+8 more)

### Community 4 - "1.0.0 (2026-12-30)"
Cohesion: 0.50
Nodes (3): 1.0.0 (2026-12-30), Changelog, Features

### Community 5 - "release-please-config.json"
Cohesion: 0.50
Nodes (3): include-component-in-tag, packages, $schema

### Community 6 - "MY_Model"
Cohesion: 0.05
Nodes (6): MY_Model, Kelompok_peserta_seni_model, Perolehan_medali_seni_model, Perolehan_medali_tanding_model, Peserta_seni_model, Peserta_tanding_model

### Community 7 - "Printer_model"
Cohesion: 0.10
Nodes (5): Resources_model, Peserta_tanding_model_simple, Services_model, User_admin_model, Print_layout_model

### Community 10 - "bracket-pdf-worker.js"
Cohesion: 0.06
Nodes (39): jszip, pdf-lib, playwright, allowedUrl(), atomicJson(), certificateStorage(), { chromium }, fs (+31 more)

### Community 12 - "Sptjm_model"
Cohesion: 0.13
Nodes (8): {closure#11}(), {closure#2}(), {closure#5}(), {closure#6}(), {closure#7}(), {closure#8}(), {closure#9}(), Sptjm_model

### Community 19 - "certificate_editor.js"
Cohesion: 0.31
Nodes (17): apply(), applyZoom(), changed(), fitZoom(), initializePreview(), keys(), move(), parsePosition() (+9 more)

### Community 22 - "🥋 DPS Printer"
Cohesion: 0.11
Nodes (16): Aset Offline DPS Printer, Batas Mode Offline, Inventaris CDN, 🏗 Arsitektur, 🥋 DPS Printer, ✨ Fitur, 🚀 Instalasi, ⚙ Konfigurasi (+8 more)

### Community 23 - "qrcode.min.js"
Cohesion: 0.21
Nodes (5): a(), b(), d(), r(), s()

### Community 27 - "connect"
Cohesion: 0.54
Nodes (7): connect(), select(), fit(), movable(), move(), start(), sync()

### Community 29 - "generate_sertifikat.php"
Cohesion: 0.43
Nodes (6): getChecks(), loadBatches(), renderBatches(), startPolling(), poll(), updateCount()

### Community 36 - "sptjm-layout.js"
Cohesion: 0.46
Nodes (6): fitPreview(), pointsChanged(), setText(), updatePreview(), updateProfile(), updateText()

## Knowledge Gaps
- **83 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `MY_Model` connect `MY_Model` to `Printer_model`?**
  _High betweenness centrality (0.035) - this node is a cross-community bridge._
- **Should `Printer_model` be split into smaller, more focused modules?**
  _Cohesion score 0.12554112554112554 - nodes in this community are weakly interconnected._
- **Why does `MY_Controller` connect `Printer` to `Sptjm`, `Auth`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `Printer` be split into smaller, more focused modules?**
  _Cohesion score 0.05174825174825175 - nodes in this community are weakly interconnected._
- **Why does `Sptjm_model` connect `Sptjm_model` to `Printer_model`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `release-please.yml` be split into smaller, more focused modules?**
  _Cohesion score 0.11764705882352941 - nodes in this community are weakly interconnected._
- **Should `MY_Model` be split into smaller, more focused modules?**
  _Cohesion score 0.05365402405180388 - nodes in this community are weakly interconnected._
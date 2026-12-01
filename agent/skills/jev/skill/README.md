# JEV-Style Deep Inquiry & Elicitation Skill (v1.1.0)

> **ทักษะ AI ซักถามเจาะลึก อ้างอิง Official Docs สดตามวันที่เครื่องผู้ใช้ ดึงขุมพลัง MCP บันทึกบริบทโปรเจกต์ และเตรียมความพร้อมก่อนลงมือทำ**

---

## 🎯 วัตถุประสงค์ (Purpose)

Skill นี้ถูกออกแบบมาเพื่อให้ AI ทุกตัว (Claude, ChatGPT/OpenAI, Gemini, Cursor, Copilot, Windsurf, DeepSeek ฯลฯ) ทำงานด้วยมาตรฐานเดียวกัน:

1. **ถามเจาะลึกระดับ Atomic (In-depth Atomic Questioning)**: แตกประเด็นเป็นคำถามย่อยที่ชัดเจน ไม่ถามเหวี่ยงแห เพื่อเค้นความต้องการที่แท้จริง
2. **อ้างอิงวันที่ปัจจุบันของเครื่องผู้ใช้ (System Date Anchor)**: AI จะอ้างอิงวันที่และปีปัจจุบันของเครื่องผู้ใช้เป็นหลัก ไม่ใช้ Memory เก่าที่หลงยุค
3. **อ่าน Official Docs จากเว็บทางการ (Zero-Hallucination via Live Web Docs)**: บังคับให้อ่าน Document และ Release Notes จากเว็บ Offical ของเครื่องมือนั้นๆ ห้ามคาดเดา Syntax หรือ API เอง
4. **เลือกระหว่าง Latest Stable หรือ LTS**: ล็อกเวอร์ชันของทุก Component ให้ชัดเจน พร้อมบันทึกเหตุผล
5. **ค้นหาและดึงพลัง MCP (Model Context Protocol)**: ตรวจสอบว่าเครื่องมือ/Database/Devtool ตัวใดมี MCP Server หากมีให้ดึงมาเชื่อมต่อเพื่อให้ AI สั่งงานระบบได้เต็มประสิทธิภาพ 100%
6. **บันทึกแยกเฉพาะโปรเจกต์ (Project-specific Context Persistence)**: บันทึกข้อมูลลงในโฟลเดอร์ `.project-context/` ของโปรเจกต์นั้นๆ เสมอ
7. **ถามจนกว่าจะพร้อมจริง 100% (Readiness Gatekeeping)**: ไม่อนุญาตให้เริ่มเขียนโค้ดหรือทำงานจริงจนกว่าจะผ่านเกณฑ์ความพร้อมครบถ้วน (Definition of Ready - DoR)

---

## 🔄 กระบวนการทำงาน 5 ขั้นตอน (The Complete Workflow)

```mermaid
flowchart TD
    Start([ผู้ใช้เริ่มตั้งโจทย์ / มีไอเดีย]) --> Phase1[Phase 1: Atomic Inquiry<br/>วิเคราะห์และถามเจาะลึกเป็นข้อๆ แบบ Typed]
    Phase1 --> WaitUser[ผู้ใช้ตอบคำถาม]
    WaitUser --> Phase2[Phase 2: Live Docs Research<br/>อิงวันที่ปัจจุบันของเครื่องผู้ใช้ ค้นเว็บ Official ดึงเวอร์ชัน Latest/LTS]
    Phase2 --> Phase3[Phase 3: MCP Discovery & Tooling<br/>ตรวจหา MCP Server ของ Database/เครื่องมือมาเชื่อมต่อ]
    Phase3 --> Phase4[Phase 4: Context Persistence<br/>บันทึก/อัปเดตไฟล์ใน .project-context/]
    Phase4 --> Phase5{Phase 5: Readiness Gate<br/>ความพร้อมถึง 100% หรือยัง?}
    Phase5 -- "ยังมีจุดคลุมเครือ (< 100%)" --> Phase1
    Phase5 -- "พร้อมสมบูรณ์ (100%)" --> Ready([ส่งมอบ Blueprint สรุป ลิสต์ MCP และเริ่ม Execute])
```

---

## 📂 โครงสร้างไฟล์ในโฟลเดอร์ `.project-context/`

```text
<project-root>/
└── .project-context/
    ├── SPECIFICATION.md       # สเปก ฟังก์ชัน ลิงก์ Official Doc และเวอร์ชันที่ล็อกไว้
    ├── DECISION_LOG.md        # บันทึกการตัดสินใจทางสถาปัตยกรรม (ADR) ทำไมเลือก Latest vs LTS
    ├── READINESS_CHECKLIST.md  # เช็กลิสต์ความพร้อมก่อนลงมือทำ (DoR)
    ├── mcp_servers.json       # การตั้งค่า MCP Servers ที่เชื่อมต่อกับโปรเจกต์
    └── state.json             # สถานะปัจจุบันของคำถาม, ข้อมูลที่ได้, และระดับความพร้อม
```

---

## 🛠️ วิธีติดตั้งและใช้งานกับ AI แต่ละแพลตฟอร์ม

### 1. ใช้กับ Claude Code / Agentic MCP

นำไฟล์ [`SKILL.md`](file:///C:/Users/Administrator/Desktop/skill/SKILL.md) ไปวางใน `.claude/skills/` หรือเรียกใช้เป็น Global Skill

### 2. ใช้กับ Cursor / Windsurf

คัดลอกเนื้อหาจาก [`rules_cursor_windsurf.md`](file:///C:/Users/Administrator/Desktop/skill/rules_cursor_windsurf.md) ไปใส่ในไฟล์ `.cursorrules` หรือ `.windsurfrules` ของโปรเจกต์

### 3. ใช้กับ ChatGPT / Claude Web / Gemini Web / Custom GPTs

คัดลอกข้อความใน [`system_prompt.md`](file:///C:/Users/Administrator/Desktop/skill/system_prompt.md) ไปวางใน System Instructions หรือ Custom GPT instructions

---

## ⚡ สคริปต์เริ่มต้นโปรเจกต์อัตโนมัติ

เพียงรันคำสั่งใน PowerShell:

```powershell
powershell -ExecutionPolicy Bypass -File "C:\Users\Administrator\Desktop\skill\init_project_context.ps1" -TargetDir "C:\path\to\your-project"
```

หรือ Python:

```bash
python "C:\Users\Administrator\Desktop\skill\init_project_context.py" "C:\path\to\your-project"
```

โฟลเดอร์ `.project-context/` พร้อมเทมเพลต Official Docs, MCP Servers, และ Readiness Checklist จะถูกสร้างขึ้นทันที

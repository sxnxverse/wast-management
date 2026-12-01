# Definition of Ready (DoR) Checklist

> เกณฑ์ประเมินความพร้อมก่อนเริ่มลงมือเขียนโค้ดหรือดำเนินการจริง (ต้องผ่านครบ 100% จึงจะเริ่มทำได้)
> อ้างอิงเวลาและเวอร์ชัน ณ วันที่เครื่องผู้ใช้

---

## 1. วัตถุประสงค์และขอบเขต (Scope & Goals) [น้ำหนัก 15%]

- [ ] เป้าหมายหลักของฟังก์ชัน/โปรเจกต์ชัดเจน
- [ ] สิ่งที่ "ทำ" และ "ไม่ทำ" (In-scope vs Out-of-scope) ถูกระบุชัดเจน
- [ ] เงื่อนไขการตรวจรับงาน (Acceptance Criteria) ชัดเจน

## 2. ตรวจสอบ Official Docs & ล็อกเวอร์ชัน Latest/LTS [น้ำหนัก 25%]

- [ ] อ้างอิงวันที่ปัจจุบันของระบบผู้ใช้ในการเช็ค Release ล่าสุด
- [ ] ค้นหาและตรวจสอบจาก Official Documentation หรือ GitHub Releases โดยตรง (ไม่พึ่งพา memory เก่า)
- [ ] ล็อกเวอร์ชันชัดเจน (ระบุเหตุผลว่าทำไมเลือก Latest Stable หรือ LTS ในแต่ละตัว)
- [ ] ตรวจสอบว่าไม่มีการใช้ Deprecated APIs หรือ Breaking changes

## 3. การประเมินและเชื่อมต่อ MCP (Model Context Protocol) [น้ำหนัก 15%]

- [ ] สำรวจว่าเครื่องมือ, Database หรือ Services ที่ใช้ มี MCP Server หรือไม่
- [ ] หากมี ได้ระบุคำสั่งการรัน MCP ใน `.project-context/mcp_servers.json` แล้ว
- [ ] กำหนดสิทธิ์และการเข้าถึงของ MCP อย่างปลอดภัย

## 4. โครงสร้างข้อมูลและ Data Flow (Data & Interfaces) [น้ำหนัก 15%]

- [ ] รูปแบบ Input / Request payload ชัดเจน
- [ ] รูปแบบ Output / Response payload ชัดเจน
- [ ] Validation Rules และ Error Codes ระบุครบถ้วน

## 5. ความปลอดภัยและกรณีผิดพลาด (Security & Edge Cases) [น้ำหนัก 15%]

- [ ] การจัดการ Auth / Permissions / Secrets
- [ ] กรณี Network ขัดข้อง / Timeout / Fallback logic
- [ ] ขีดจำกัดประสิทธิภาพและ Rate Limit

## 6. แผนการลงมือทำและสถาปัตยกรรม (Execution Plan) [น้ำหนัก 15%]

- [ ] รายชื่อไฟล์และโครงสร้างโฟลเดอร์ที่ต้องสร้าง/แก้ไข
- [ ] ลำดับขั้นตอนการ Implement ทีละ Step
- [ ] ผู้ใช้ยืนยันและอนุมัติ Blueprint ขั้นสุดท้าย

---

**คะแนนความพร้อมรวมปัจจุบัน**: {{CURRENT_PERCENTAGE}}%

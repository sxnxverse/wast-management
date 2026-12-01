#!/usr/bin/env python3
"""
JEV Deep Inquiry - Context Initializer (v1.1.0)
สร้างโฟลเดอร์ .project-context/ พร้อมเทมเพลต Official Docs, MCP, และ State
"""

import os
import sys
import json
from datetime import datetime

def init_context(target_dir="."):
    target_path = os.path.abspath(target_dir)
    context_dir = os.path.join(target_path, ".project-context")
    os.makedirs(context_dir, exist_ok=True)
    
    script_dir = os.path.dirname(os.path.abspath(__file__))
    templates_dir = os.path.join(script_dir, "templates")
    project_name = os.path.basename(target_path) or "MyProject"
    timestamp = datetime.now().isoformat()
    date_str = datetime.now().strftime("%Y-%m-%d")
    
    files_to_create = {
        "SPECIFICATION.md": "SPECIFICATION.template.md",
        "DECISION_LOG.md": "DECISION_LOG.template.md",
        "READINESS_CHECKLIST.md": "READINESS_CHECKLIST.template.md",
        "mcp_servers.json": "mcp_servers.template.json",
        "state.json": "state.template.json"
    }
    
    for filename, template_name in files_to_create.items():
        dest_file = os.path.join(context_dir, filename)
        if os.path.exists(dest_file):
            print(f"[SKIP] {filename} exists already.")
            continue
            
        template_file = os.path.join(templates_dir, template_name)
        if os.path.exists(template_file):
            with open(template_file, "r", encoding="utf-8") as f:
                content = f.read()
        else:
            content = f"# {filename}\nCreated for {project_name}\n"
            
        content = content.replace("{{PROJECT_NAME}}", project_name)
        content = content.replace("{{TIMESTAMP}}", timestamp)
        content = content.replace("{{DATE}}", date_str)
        content = content.replace("{{READINESS_SCORE}}", "0")
        content = content.replace("{{CURRENT_PERCENTAGE}}", "0")
        
        with open(dest_file, "w", encoding="utf-8") as f:
            f.write(content)
        print(f"[CREATED] {dest_file}")
        
    print(f"\n✅ .project-context successfully initialized for project '{project_name}' at:\n{context_dir}")

if __name__ == "__main__":
    target = sys.argv[1] if len(sys.argv) > 1 else "."
    init_context(target)

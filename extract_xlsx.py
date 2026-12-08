import zipfile
import xml.etree.ElementTree as ET
import sys

def extract_xlsx(file_path):
    try:
        with zipfile.ZipFile(file_path, 'r') as z:
            # Get shared strings
            shared_strings = []
            if 'xl/sharedStrings.xml' in z.namelist():
                ss_content = z.read('xl/sharedStrings.xml')
                ss_root = ET.fromstring(ss_content)
                namespace = {'main': 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'}
                for si in ss_root.findall('main:si', namespace):
                    t = si.find('main:t', namespace)
                    if t is not None and t.text is not None:
                        shared_strings.append(t.text)
                    else:
                        # Sometimes strings are formatted with runs (<r><t>...</t></r>)
                        parts = []
                        for r in si.findall('main:r', namespace):
                            rt = r.find('main:t', namespace)
                            if rt is not None and rt.text is not None:
                                parts.append(rt.text)
                        shared_strings.append("".join(parts))

            # Get sheet names
            wb_content = z.read('xl/workbook.xml')
            wb_root = ET.fromstring(wb_content)
            namespace = {'main': 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'}
            sheets = wb_root.find('main:sheets', namespace)
            
            sheet_mapping = {} # rId -> sheet name
            for sheet in sheets.findall('main:sheet', namespace):
                sheet_name = sheet.attrib.get('name')
                sheet_id = sheet.attrib.get('{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id')
                sheet_mapping[sheet_id] = sheet_name
            
            # Map rId to target file
            rels_content = z.read('xl/_rels/workbook.xml.rels')
            rels_root = ET.fromstring(rels_content)
            rels_ns = {'rels': 'http://schemas.openxmlformats.org/package/2006/relationships'}
            
            file_mapping = {}
            for rel in rels_root.findall('rels:Relationship', rels_ns):
                if 'worksheet' in rel.attrib.get('Type', ''):
                    file_mapping[rel.attrib.get('Id')] = rel.attrib.get('Target')
                    
            print(f"File: {file_path}")
            print(f"Sheets found: {list(sheet_mapping.values())}")
            
            # Extract content from all sheets
            for rid, sheet_name in sheet_mapping.items():
                print(f"\n--- Sheet: {sheet_name} ---")
                target = file_mapping.get(rid)
                if not target:
                    continue
                
                sheet_path = f"xl/{target}"
                if sheet_path not in z.namelist():
                    continue
                    
                sheet_content = z.read(sheet_path)
                sheet_root = ET.fromstring(sheet_content)
                
                sheetData = sheet_root.find('main:sheetData', namespace)
                if sheetData is None:
                    continue
                    
                for row in sheetData.findall('main:row', namespace):
                    row_data = []
                    for c in row.findall('main:c', namespace):
                        v = c.find('main:v', namespace)
                        cell_val = ""
                        if v is not None and v.text is not None:
                            if c.attrib.get('t') == 's': # shared string
                                try:
                                    cell_val = shared_strings[int(v.text)]
                                except:
                                    cell_val = v.text
                            else:
                                cell_val = v.text
                        row_data.append(cell_val)
                    if any(row_data):
                        print(" | ".join(row_data))
                        
    except Exception as e:
        print(f"Error: {e}")

if __name__ == '__main__':
    extract_xlsx(sys.argv[1])

import os
import re

router_modules_dir = "/home/navdisenyo/menu/resources/js/router/modules"

def process_file(filepath):
    with open(filepath, 'r') as f:
        content = f.read()

    # Match lines like: import NameComponent from "path";
    # We want to catch the imported name and the path.
    # Group 1: Component name, Group 2: Path
    pattern = re.compile(r'^import\s+(\w+)\s+from\s+[\'"](.+?)[\'"];?$', re.MULTILINE)
    
    matches = list(pattern.finditer(content))
    if not matches:
        return False

    new_content = content
    # We replace from the end to the beginning to avoid indexing issues during replacement
    for match in reversed(matches):
        full_line = match.group(0)
        component_name = match.group(1)
        path = match.group(2)
        
        # Only convert imports that point to components
        if 'components/' in path:
            replacement = f"const {component_name} = () => import('{path}');"
            new_content = new_content[:match.start()] + replacement + new_content[match.end():]
            print(f"  Converted {component_name} in {os.path.basename(filepath)}")

    if new_content != content:
        with open(filepath, 'w') as f:
            f.write(new_content)
        return True
    return False

# Main execution
print("Starting routing code-splitting conversion...")
for root, dirs, files in os.walk(router_modules_dir):
    for file in files:
        if file.endswith('.js'):
            filepath = os.path.join(root, file)
            process_file(filepath)

# Also process index.js in router directory
process_file("/home/navdisenyo/menu/resources/js/router/index.js")
print("Routing code-splitting conversion completed!")

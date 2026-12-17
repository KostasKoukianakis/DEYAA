import { createHash } from "node:crypto";
import { basename } from "node:path";
import ts from "typescript";
import type { Plugin } from "vite";

const groups: [RegExp, string][] = [
  [/Header|SiteMenu|Footer/, "Μενού και υποσέλιδο"],
  [/about|About|BoardMember/, "Η ΔΕΥΑΑ"],
  [/deyaaEService|EService|ExternalService|Payment|ProblemReporting|BillCalculator/, "Ηλεκτρονικές υπηρεσίες"],
  [/Contact|contact|Newsletter/, "Επικοινωνία"],
  [/ServicesHub|PalladioService/, "Υπηρεσίες"],
  [/Privacy|Cookie/, "Απόρρητο"],
  [/Sustain|sustain/, "Βιωσιμότητα"],
  [/Tenders|AnnouncementsArchive|NewsSection|AnnouncementDetail/, "Ανακοινώσεις και διαγωνισμοί"],
  [/Hero|homeSections|deyaaServiceHub|Index/, "Αρχική"],
];

// Compile display strings into a field catalogue without making editors manage code or JSON.
export function wordpressContent(base: string): Plugin {
  const fields: Record<string, {group:string; source:string; value:string; type:string}> = {};
  return {
    name: "deyaa-wordpress",
    enforce: "pre",
    transform(code, id) {
      if (!/\/src\/.*\.tsx?$/.test(id)) return;
      const source = basename(id).replace(/\.tsx?$/, "");
      const group = groups.find(([pattern]) => pattern.test(source))?.[1];
      const edits: {start:number; end:number; replacement:string}[] = [];
      if (group && !id.includes("/hooks/") && !id.includes("/lib/")) {
        const file = ts.createSourceFile(id, code, ts.ScriptTarget.Latest, true);
        function visit(node: ts.Node) {
          if (ts.isJsxText(node) || ts.isStringLiteral(node)) {
            const text = node.text.trim();
            const parent = node.parent;
            const attr = ts.isJsxAttribute(parent);
            const prop = ts.isPropertyAssignment(parent) ? parent.name.getText(file) : "";
            const jsx = ts.isJsxText(node);
            const slot = jsx || (attr && /^(title|alt|placeholder|label|description|headline|href|src|to|aria-label)$/.test(parent.name.getText(file)))
              || ts.isBindingElement(parent) || ts.isVariableDeclaration(parent) || ts.isArrayLiteralExpression(parent)
              || ts.isJsxExpression(parent) || (prop && !/^(id|key|value|slug|className|type|code)$/.test(prop));
            const type = /^(https:\/\/|tel:|mailto:)/.test(text) ? "url"
              : /^\/hero\/.*\.webp$/.test(text) ? "image"
              : ((prop==="href" || attr && parent.name.getText(file)==="to") && /^\/(?!\/)/.test(text)) ? "path"
              : /[Α-ωΆ-Ώ]|^\+?\d[\d -]{4,}$|@deyaa\.gr|^e-services$/i.test(text) ? "text" : "";
            if (slot && type && text && !text.includes("=>") && !text.includes("\\n")) {
              const key = createHash("sha256").update(source+"|"+type+"|"+text).digest("hex").slice(0,16);
              fields[key]={group,source,value:text,type};
              const fallback = jsx ? JSON.stringify(text.replace(/\s+/g," ")) : node.getText(file);
              const expression = '(window.deyaa?.fields?.["'+key+'"] || '+fallback+')';
              edits.push({start:node.getStart(file), end:node.end, replacement:jsx || attr ? "{"+expression+"}" : expression});
            }
          }
          ts.forEachChild(node,visit);
        }
        visit(file);
      }
      for (const edit of edits.reverse()) code=code.slice(0,edit.start)+edit.replacement+code.slice(edit.end);
      if (base !== "/") code=code.replace(/(["'`(])\/(hero|video|assets)\//g, "$1"+base+"$2/");
      return {code,map:null};
    },
    generateBundle() {
      this.emitFile({type:"asset",fileName:"fields.json",source:JSON.stringify(fields)});
    }
  };
}

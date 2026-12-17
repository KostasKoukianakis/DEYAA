import { createRoot } from "react-dom/client";

import "./index.css";

const cms = window.deyaa;
if (cms) {
  const lang = new URLSearchParams(location.search).get("lang") || sessionStorage.getItem("deyaa-lang") || cms.lang;
  cms.lang = lang === "en" ? "en" : "el";
  sessionStorage.setItem("deyaa-lang", cms.lang);
  document.documentElement.lang = cms.lang;
  cms.lists = {...cms.listLocales?.el, ...cms.listLocales?.[cms.lang]};
  if (cms.lang === "en") cms.fields = {...cms.fields, ...cms.translations};
}
void import("./App").then(({default: App}) => {
  createRoot(document.getElementById("root")!).render(<App />);
});

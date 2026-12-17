import { useMutation, useQuery } from "@tanstack/react-query";

declare global {
  interface Window {
    deyaa?: {
      hidden?: string[];
      seo?: Record<string, {title:string;description?:string}>;
      lists?: Record<string, Record<string,string>[]>;
      listLocales?: Record<string, Record<string, Record<string,string>[]>>;
      site: string; local: boolean; lang: string; translations: Record<string,string>; rates: Record<string,number>; logo: string; fields: Record<string,string> };
  }
}

export const site = window.deyaa?.site || import.meta.env.VITE_WORDPRESS_URL || "http://127.0.0.1:8181/";
export const localSite = window.deyaa?.local ?? (new URL(site).hostname === "127.0.0.1");

async function api<T>(path: string, data?: FormData): Promise<T> {
  const url = new URL("index.php", site);
  url.searchParams.set("rest_route", "/deyaa/v1/" + path);
  const response = await fetch(url, { method: data ? "POST" : "GET", body: data, credentials: "omit" });
  const result = await response.json();
  if (!response.ok) throw new Error(result.message || "Αδυναμία σύνδεσης.");
  return result;
}

type Fields = Record<string, string | number | null | File[]>;
function useSubmission(path: string) {
  return useMutation({
    mutationFn: (fields: Fields) => {
      const body = new FormData();
      for (const [name,value] of Object.entries(fields)) {
        if (Array.isArray(value)) value.forEach(file=>body.append("photos[]",file));
        else if (value != null) body.set(name,String(value));
      }
      return api<{id:string}>(path,body);
    }
  });
}
export const useCreateContactMessage = () => useSubmission("contact");
export const useCreateProblem = () => useSubmission("problem");
export const useSubscribe = (stop = false) => useSubmission(stop ? "unsubscribe" : "subscribe");
export const useVerifySubscriber = (stop = false) => useMutation({
  mutationFn: (token:string) => {
    const data=new FormData();
    data.set("token", token);
    return api(stop ? "cancel" : "verify",data);
  }
});

type DocumentItem = {id:string; title:string; description:string; category:string; file_path:string; icon_name:string|null};
type Tender = {id:string; title:string; description:string; date:string; deadline:string; budget:string|null; status:string; announcement_pdf_path:string|null; tender_documents_path:string|null};
export const useActiveDocuments = () => useQuery({queryKey:["wp","documents"],queryFn:()=>api<DocumentItem[]>("documents")});
export const useTenders = () => useQuery({queryKey:["wp","tenders"],queryFn:()=>api<Tender[]>("tenders")});

import { useQuery } from "@tanstack/react-query";
import { site } from "./client";
import DOMPurify from "dompurify";

interface WordPressPost {
  id: number;
  date_gmt: string;
  title: { rendered: string };
  content?: { rendered: string };
  _embedded?: {
    "wp:term"?: { taxonomy: string; name: string; slug: string }[][];
    "wp:featuredmedia"?: { source_url?: string }[];
  };
}


function plainText(html: string) {
  return DOMPurify.sanitize(html, { ALLOWED_TAGS: [], RETURN_DOM_FRAGMENT: true }).textContent ?? "";
}

function toAnnouncement(post: WordPressPost) {
  const category = post._embedded?.["wp:term"]?.flat().find(term => term.taxonomy === "category");
  return {
    id: String(post.id),
    title: plainText(post.title.rendered),
    content: post.content?.rendered ?? "",
    excerpt: null,
    created_at: post.date_gmt + "Z",
    published_at: post.date_gmt + "Z",
    category: category && category.slug !== "uncategorized" ? plainText(category.name) : "Ανακοινώσεις",
    featured_image: post._embedded?.["wp:featuredmedia"]?.[0]?.source_url ?? null,
  };
}

async function requestPosts(signal: AbortSignal, id?: string, page = 1) {
  // The live installation uses plain permalinks.
  const url = new URL("index.php", site);
  url.searchParams.set("rest_route", "/wp/v2/posts" + (id ? "/" + id : ""));
  url.searchParams.set("_embed", "wp:term,wp:featuredmedia");
  url.searchParams.set("_fields", "id,title,date_gmt,_links,_embedded" + (id ? ",content" : ""));
  if (!id) {
    url.searchParams.set("per_page", "100");
    url.searchParams.set("page", String(page));
  }
  const response = await fetch(url, { signal, credentials: "omit" });
  if (id && response.status === 404) return null;
  if (!response.ok) throw new Error("WordPress HTTP " + response.status);
  return response;
}

export function usePublishedPosts() {
  return useQuery({
    queryKey: ["wordpress", site, "posts"],
    staleTime: 60_000,
    retry: 1,
    queryFn: async ({ signal }) => {
      const posts: WordPressPost[] = [];
      let pages = 1;
      for (let page = 1; page <= pages; page++) {
        const response = await requestPosts(signal, undefined, page);
        if (!response) throw new Error("Missing WordPress response");
        pages = Number(response.headers.get("X-WP-TotalPages") || 1);
        posts.push(...await response.json());
      }
      return posts.map(toAnnouncement);
    },
  });
}

export function usePublishedPost(id?: string) {
  return useQuery({
    queryKey: ["wordpress", site, "post", id],
    staleTime: 60_000,
    retry: 1,
    queryFn: async ({ signal }) => {
      if (!id || !/^[1-9]\d*$/.test(id)) return null;
      const response = await requestPosts(signal, id);
      return response ? toAnnouncement(await response.json()) : null;
    },
  });
}

import { useEffect } from "react";
import { useLocation } from "react-router-dom";
import { isAnalyticsAllowed } from "@/lib/cookieConsent";
import { site } from "@/integrations/wordpress/client";
import { UserWayWidget } from "@/components/UserWayWidget";
import { CookieConsent } from "@/components/CookieConsent";

export function PublicSiteWidgets() {
  const { pathname } = useLocation();
  useEffect(() => {
    const path = pathname.replace(/\/+$/, "") || "/";
    const seo = window.deyaa?.seo?.[path];
    if (seo) document.title = seo.title + " | ΔΕΥΑΑ";
    const canonical = document.querySelector<HTMLLinkElement>('link[rel="canonical"]') ?? document.createElement("link");
    const description = document.querySelector<HTMLMetaElement>('meta[name="description"]') ?? document.createElement("meta");
    if (seo?.description) {
      description.name = "description";
      description.content = seo.description;
      document.head.append(description);
    } else description.remove();
    if ((seo && path !== "/verify-email") || /^\/announcements\/[1-9]\d*$/.test(path)) {
      canonical.rel = "canonical";
      canonical.href = new URL(path,site).href;
      document.head.append(canonical);
    } else canonical.remove();
  }, [pathname]);
  useEffect(() => {
    let sent = false;
    const record = () => {
      if (sent || !isAnalyticsAllowed() || pathname === "/verify-email") return;
      sent = true;
      const url = new URL("index.php", site);
      url.searchParams.set("rest_route", "/deyaa/v1/view");
      void fetch(url, {
        method: "POST",
        credentials: "omit",
        referrerPolicy: "no-referrer",
        body: new URLSearchParams({path: pathname, consent: "yes"}),
      }).catch(() => undefined);
    };
    record();
    window.addEventListener("deyaa:cookie-consent", record);
    return () => window.removeEventListener("deyaa:cookie-consent", record);
  }, [pathname]);
  return (
    <>
      <UserWayWidget />
      <CookieConsent />
    </>
  );
}

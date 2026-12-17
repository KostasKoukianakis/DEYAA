export interface AnnouncementArchiveItem {
  id: string;
  title: string;
  date: string;
  dateIso: string;
  category: string;
  categorySlug: string;
  href: string;
  image: string;
  imageAlt: string;
}

export const deyaaAnnouncementsArchiveCopy = {
  title: "Ανακοινώσεις",
  description:
    "Όλα τα τελευταία νέα από μια οργάνωση σε συνεχή εξέλιξη. Διαβάστε ενημερώσεις, έργα και ιστορίες για τον πολίτη και το μέλλον.",
  filtersLabel: "Μπορεί να σας ενδιαφέρει",
  loading: "Φόρτωση ανακοινώσεων…",
  empty: "Δεν βρέθηκαν ανακοινώσεις σε αυτή την κατηγορία.",
  error: "Σφάλμα φόρτωσης ανακοινώσεων.",
};

/** Map DB category labels to Palladio-style filter slugs */
export function categoryToSlug(category: string): string {
  const normalized = category.trim().toLowerCase();
  if (normalized.includes("βιωσι") || normalized.includes("sustain")) return "sustainability";
  if (normalized.includes("έργ") || normalized.includes("εργ") || normalized.includes("project")) {
    return "projects";
  }
  if (normalized.includes("διαγων") || normalized.includes("tender")) return "tenders";
  return "news";
}

export function slugToLabel(slug: string): string {
  switch (slug) {
    case "sustainability":
      return "Βιωσιμότητα";
    case "projects":
      return "Έργα";
    case "tenders":
      return "Διαγωνισμοί";
    default:
      return "Ανακοινώσεις";
  }
}

const defaultImages = [
  "/hero/homepageimage.webp",
  "/hero/koyrnas.webp",
  "/hero/deksameni.webp",
  "/hero/sustain_water.webp",
  "/hero/03_c.webp",
  "/hero/03_d.webp",
];

export function pickFallbackImage(index: number): string {
  return defaultImages[index % defaultImages.length];
}

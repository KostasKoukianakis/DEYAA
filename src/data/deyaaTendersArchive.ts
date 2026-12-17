export type TenderStatus = "current" | "past" | "cancelled";

export type TenderContractType = "works" | "supplies" | "services" | "other";

export interface TenderArchiveItem {
  id: string;
  title: string;
  description: string;
  date: string;
  dateIso: string;
  deadline: string;
  deadlineIso: string;
  budget: string | null;
  status: TenderStatus;
  announcementPdfPath: string | null;
  tenderDocumentsPath: string | null;
  refNumber: string;
  contractType: TenderContractType;
  cpv: string | null;
}

export const ESHDIS_URL = "https://www.promitheus.gov.gr/";
export const DIAVGEIA_URL = "https://diavgeia.gov.gr/";

export const deyaaTendersArchiveCopy = {
  title: "Διαγωνισμοί",
  description:
    "Προκηρύξεις, διακηρύξεις και τεύχη δημοπράτησης. Όλα τα απαραίτητα έγγραφα για συμμετοχή σε διαγωνισμούς της ΔΕΥΑΑ, με διαφάνεια και άμεση πρόσβαση.",
  filtersLabel: "Κατάσταση",
  typeFilterLabel: "Τύπος σύμβασης",
  yearFilterLabel: "Έτος",
  searchPlaceholder: "Αναζήτηση διαγωνισμού…",
  searchLabel: "Αναζήτηση",
  loading: "Φόρτωση διαγωνισμών…",
  empty: "Δεν βρέθηκαν διαγωνισμοί με τα επιλεγμένα κριτήρια.",
  error: "Σφάλμα φόρτωσης διαγωνισμών.",
  sectionCurrent: "Τρέχοντες διαγωνισμοί",
  sectionPast: "Αρχείο διαγωνισμών",
  publishedLabel: "Δημοσίευση",
  deadlineLabel: "Λήξη προσφορών",
  budgetLabel: "Προϋπολογισμός",
  announcementPdf: "Διακήρυξη",
  tenderDocuments: "Τεύχη",
  clarifications: "Διευκρινίσεις",
  submitOffer: "ΕΣΗΔΗΣ",
  eshdhsEyebrow: "Ηλεκτρονική υποβολή",
  eshdhsTitle: "ΕΣΗΔΗΣ",
  eshdhsDesc: "Υποβολή προσφορών μέσω promitheus.gov.gr",
  eshdhsCta: "Άνοιγμα πύλης",
  diavgeiaTitle: "Διαύγεια",
  diavgeiaDesc: "Δημοσιεύσεις και ΑΔΑ στο εθνικό σύστημα διαφάνειας",
  diavgeiaCta: "diavgeia.gov.gr",
  howToTitle: "Πώς συμμετέχω",
  howToSteps: [
    {
      step: "01",
      title: "Λήψη εγγράφων",
      desc: "Κατεβάστε τη διακήρυξη και τα τεύχη από την κάρτα του διαγωνισμού.",
    },
    {
      step: "02",
      title: "Εγγραφή στο ΕΣΗΔΗΣ",
      desc: "Δημιουργήστε λογαριασμό οικονομικού φορέα στο promitheus.gov.gr.",
    },
    {
      step: "03",
      title: "Υποβολή προσφοράς",
      desc: "Ανεβάστε την προσφορά σας ηλεκτρονικά πριν την καταληκτική ημερομηνία.",
    },
  ],
  kpiOpen: "Ανοιχτοί",
  kpiClosed: "Αρχείο",
  kpiTotalBudget: "Εκτιμ. αξία (ανοιχτοί)",
  kpiShowing: "Εμφάνιση",
  resultsCount: (n: number) =>
    n === 1 ? "1 διαγωνισμός" : `${n} διαγωνισμοί`,
  viewCards: "Κάρτες",
  viewTable: "Πίνακας",
  tableRef: "Αρ.",
  tableTitle: "Τίτλος",
  tableType: "Τύπος",
  tableStatus: "Κατάσταση",
  tableDocs: "Έγγραφα",
  daysLeft: "Ημέρες μέχρι λήξη",
  statusOpen: "Ανοιχτός",
  statusClosed: "Ολοκληρωμένος",
  statusCancelled: "Ακυρώθηκε",
  clearFilters: "Καθαρισμός",
};

export const contractTypeLabels: Record<TenderContractType, string> = {
  works: "Έργο",
  supplies: "Προμήθεια",
  services: "Υπηρεσία",
  other: "Γενικό",
};

export function inferContractType(title: string): TenderContractType {
  const t = title.toLowerCase();
  if (
    t.includes("έργ") ||
    t.includes("εργ") ||
    t.includes("κατασκευ") ||
    t.includes("μελέτ") ||
    t.includes("μελετη")
  ) {
    return "works";
  }
  if (t.includes("υπηρεσ") || t.includes("συντήρη") || t.includes("παροχή")) {
    return "services";
  }
  if (t.includes("προμήθ") || t.includes("προμηθ")) {
    return "supplies";
  }
  return "other";
}

export function parseBudgetEuros(budget: string | null): number {
  if (!budget) return 0;
  const digits = budget.replace(/[^\d]/g, "");
  return digits ? Number.parseInt(digits, 10) : 0;
}

export function formatBudgetTotal(total: number): string {
  if (total <= 0) return "—";
  return new Intl.NumberFormat("el-GR", {
    style: "currency",
    currency: "EUR",
    maximumFractionDigits: 0,
  }).format(total);
}

export function statusLabel(
  status: TenderStatus,
  copy = deyaaTendersArchiveCopy,
): string {
  switch (status) {
    case "current":
      return copy.statusOpen;
    case "past":
      return copy.statusClosed;
    case "cancelled":
      return copy.statusCancelled;
    default:
      return copy.statusOpen;
  }
}

export type TenderFilterSlug = "all" | "current" | "past";

export const tenderFilters: Array<{ slug: TenderFilterSlug; label: string }> = [
  { slug: "all", label: "Όλοι" },
  { slug: "current", label: "Ανοιχτοί" },
  { slug: "past", label: "Αρχείο" },
];

export type TenderTypeFilter = "all" | TenderContractType;

export const tenderTypeFilters: Array<{ slug: TenderTypeFilter; label: string }> = [
  { slug: "all", label: "Όλοι οι τύποι" },
  { slug: "works", label: "Έργα" },
  { slug: "supplies", label: "Προμήθειες" },
  { slug: "services", label: "Υπηρεσίες" },
];

export type TenderYearFilter = "all" | string;

export function getAvailableYears(items: TenderArchiveItem[]): string[] {
  const years = new Set(items.map((item) => item.dateIso.slice(0, 4)));
  return [...years].sort((a, b) => Number(b) - Number(a));
}

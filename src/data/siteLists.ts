import defaults from "../../wordpress/theme/lists.json";
import type { BoardMember, AboutTimelineMilestone, OrgDepartment } from "./aboutContent";

type Lists = {
  boardMembers: BoardMember[];
  aboutTimelineMilestones: AboutTimelineMilestone[];
  orgDepartments: OrgDepartment[];
  primaryLinks: {name: string; href: string}[];
  faultPhones: {label: string; tel: string; display: string; detail?: string}[];
};

export function siteList<K extends keyof Lists>(key: K): Lists[K] {
  const rows = window.deyaa?.lists?.[key] ?? defaults[key];
  return rows.map(row => {
    const item = {...row};
    for (const field of ["image", "chapterBackgroundImage"]) {
      if (item[field]?.startsWith("/" + "hero/")) item[field] = import.meta.env.BASE_URL + item[field].slice(1);
    }
    return item;
  }) as Lists[K];
}

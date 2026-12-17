import small from "@/assets/deyaa-112.webp";
import medium from "@/assets/deyaa-224.webp";
import large from "@/assets/deyaa-448.webp";
import wide from "@/assets/deyaa-672.webp";

export function SiteLogo({className, alt, footer = false}: {className:string; alt:string; footer?:boolean}) {
  const logo = window.deyaa?.logo;
  return <img className={className} alt={alt} src={logo || medium}
    srcSet={logo ? undefined : [small+" 112w", medium+" 224w", large+" 448w", wide+" 672w"].join(", ")}
    sizes={footer ? "225px" : "94px"} loading={footer ? "lazy" : "eager"} />;
}

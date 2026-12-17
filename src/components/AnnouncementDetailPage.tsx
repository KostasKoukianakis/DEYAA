import { useEffect, useMemo } from "react";
import { Link, useParams } from "react-router-dom";
import { cn } from "@/lib/utils";
import { usePublishedPost, usePublishedPosts } from "@/integrations/wordpress/announcements";
import { DeyaaNewsSection } from "@/components/DeyaaNewsSection";
import { DeyaaContactSection } from "@/components/DeyaaContactSection";
import {
  buildRelatedNewsPostsFromPublished,
  deyaaAnnouncementDetailCopy,
  mapPostToDetail,
  type AnnouncementDetail,
} from "@/data/deyaaAnnouncementDetails";
import type { DeyaaNewsPost } from "@/data/deyaaNewsPosts";

interface AnnouncementDetailViewProps {
  detail: AnnouncementDetail;
  newsPosts: DeyaaNewsPost[];
}

function AnnouncementDetailView({ detail, newsPosts }: AnnouncementDetailViewProps) {
  const copy = deyaaAnnouncementDetailCopy;

  return (
    <>
      <main className="palladio-news-article">
        <section className="palladio-news-article__hero" aria-labelledby="article-heading">
          <div className="palladio-news-article__hero-inner">
            <div className="palladio-news-article__hero-top">
              <nav className="palladio-news-article__breadcrumb" aria-label="Breadcrumb">
                <Link to="/announcements" className="palladio-news-article__breadcrumb-link">
                  {copy.breadcrumb}
                </Link>
                <img
                  src="/hero/arrow-down.png"
                  alt=""
                  className="palladio-news-article__breadcrumb-arrow"
                  aria-hidden
                  decoding="async"
                />
              </nav>

              <h1 id="article-heading" className="palladio-news-article__title">
                {detail.title}
              </h1>
            </div>

            <div className="palladio-news-article__featured">
              <img
                src={detail.image}
                alt={detail.imageAlt}
                className="palladio-news-article__featured-image"
                decoding="async"
                fetchPriority="high"
              />
            </div>

            <div className="palladio-news-article__meta">
              <time className="palladio-news-article__date" dateTime={detail.dateIso}>
                {detail.date}
              </time>
              <span className="palladio-news-article__pill">{detail.category}</span>
            </div>
          </div>
        </section>

        <section className="palladio-news-article__content" aria-label="Κείμενο ανακοίνωσης">
          <div className="palladio-news-article__content-inner">
            {detail.bodyHtml ? (
              <>
                {detail.paragraphs.length > 0 && (
                  <p className="palladio-news-article__paragraph palladio-news-article__paragraph--lead">
                    {detail.paragraphs[0]}
                  </p>
                )}
                <div
                  className="palladio-news-article__body palladio-news-article__body--html"
                  dangerouslySetInnerHTML={{ __html: detail.bodyHtml }}
                />
              </>
            ) : (
              <div className="palladio-news-article__body">
                {detail.paragraphs.map((paragraph, index) => (
                  <p
                    key={index}
                    className={cn(
                      "palladio-news-article__paragraph",
                      index === 0 && "palladio-news-article__paragraph--lead",
                    )}
                  >
                    {paragraph}
                  </p>
                ))}
              </div>
            )}
          </div>
        </section>
      </main>

      {newsPosts.length >= 3 && (
        <DeyaaNewsSection
          key={newsPosts.map((post) => post.id).join("-")}
          id="section-04-article"
          endId="end-news-article"
          sectionIndex="04"
          className="relative z-20"
          posts={newsPosts}
        />
      )}

      <DeyaaContactSection
        id="section-05-article"
        downloadsId="section-05-article-downloads"
        sectionIndex="05"
        className="relative z-20"
      />
    </>
  );
}

export function AnnouncementDetailPage() {
  const { id } = useParams<{ id: string }>();
  const copy = deyaaAnnouncementDetailCopy;

  const { data: post, isLoading, error } = usePublishedPost(id);
  const { data: allPosts = [] } = usePublishedPosts();
  const detail = useMemo(() => {
    if (!post) return null;
    return mapPostToDetail(post, Math.max(allPosts.findIndex(item => item.id === post.id), 0));
  }, [post, allPosts]);

  const newsPosts = useMemo(
    () => id && allPosts.length >= 4 ? buildRelatedNewsPostsFromPublished(allPosts, id) : [],
    [allPosts, id],
  );

  useEffect(() => {
    if (detail?.title) {
      document.title = `${detail.title} · ΔΕΥΑΑ`;
    }

  }, [detail?.title]);

  if (isLoading) {
    return (
      <main className="palladio-news-article">
        <p className="palladio-news-article__status">{copy.loading}</p>
      </main>
    );
  }

  if (!detail) {
    return (
      <main className="palladio-news-article">
        <div className="palladio-news-article__hero-inner">
          <p className="palladio-news-article__status">{error ? "Αδυναμία φόρτωσης ανακοίνωσης." : copy.notFound}</p>
          <Link to="/announcements" className="palladio-news-article__back-link">
            {copy.backToArchive}
          </Link>
        </div>
      </main>
    );
  }

  return <AnnouncementDetailView detail={detail} newsPosts={newsPosts} />;
}

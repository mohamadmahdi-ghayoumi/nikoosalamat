import React from 'react'
import PageHeaderArtwork from './PageHeaderArtwork.jsx'
import { SiteText, useSiteConfig, siteMediaUrl } from '../../features/site/SiteConfig.jsx'

export default function PageHero({ eyebrow, title, description, artwork, editableCopy = true }) {
  const { config } = useSiteConfig()
  const prefix = artwork || window.location.pathname.split('/')[1] || 'home'
  const cover = config.images?.[`page.${prefix}.cover`]
  return (
    <section className={`page-hero${artwork ? ' page-hero--illustrated' : ''}`}>
      {cover ? (
        <img
          className="cms-page-cover"
          src={siteMediaUrl(cover.url)}
          alt={cover.alt || ''}
          style={{ objectFit: cover.fit || 'cover' }}
        />
      ) : artwork ? (
        <PageHeaderArtwork name={artwork} />
      ) : (
        <div className="page-hero-pattern" aria-hidden="true">
          ♞
        </div>
      )}
      <div className="page-hero-inner">
        {eyebrow && (
          <span className="eyebrow light">
            {editableCopy ? <SiteText field={`page.${prefix}.eyebrow`}>{eyebrow}</SiteText> : eyebrow}
          </span>
        )}
        <h1>
          {editableCopy ? <SiteText field={`page.${prefix}.title`}>{title}</SiteText> : title}
        </h1>
        <p>
          {editableCopy ? <SiteText field={`page.${prefix}.description`}>{description}</SiteText> : description}
        </p>
      </div>
    </section>
  )
}

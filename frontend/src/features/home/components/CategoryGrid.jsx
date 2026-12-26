import React from 'react'
import { categoryImages } from '../data/categoryImages.js'
import { SiteImage, SiteText, useSiteConfig } from '../../site/SiteConfig.jsx'
import { EditableText } from './HomeTextEditor.jsx'

const tiles = [0, 4, 6, 1, 2, 5, 3, null]
const captions = [
  'مراقبت از سم',
  'سلامت پستان',
  'تب برفکی',
  'ضدعفونی',
  'کنترل مگس',
  'سلامت اسب',
  'کود سبز',
  'همه راهکارها',
]

export default function CategoryGrid({ navigate }) {
  const { config } = useSiteConfig()
  return (
    <section className="farm-block" id="categories">
      <h2>
        <EditableText field="categories.title">راهکارها</EditableText>
      </h2>
      <div className="farm-topics">
        {tiles.map((index, i) => {
          const item = categoryImages[index]
          const path = item?.path ?? '/solutions'
          const field = 'category.' + index
          return (
            <a key={path} href={path} onClick={(event) => navigate(event, path)}>
              {item && config.images?.[field] ? (
                <SiteImage field={field} src={item.image} alt="" />
              ) : (
                <span
                  aria-hidden="true"
                  style={{
                    backgroundPosition: ((i % 4) * 100) / 3 + '% ' + (i < 4 ? 0 : 100) + '%',
                  }}
                />
              )}
              <strong>
                <SiteText field={item ? 'category.caption.' + index : 'home.categories.action'}>
                  {captions[i]}
                </SiteText>
              </strong>
            </a>
          )
        })}
      </div>
    </section>
  )
}

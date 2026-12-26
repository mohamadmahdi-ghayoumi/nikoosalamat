import React from 'react'
import ProductCard from './ProductCard.jsx'
import { productGroups } from '../data/productCategories.js'

const filters = [
  ['', 'همه'],
  ['دام', 'دام'],
  [productGroups.horses.category, 'اسب'],
  [productGroups.agriculture.category, 'کشاورزی'],
  [productGroups.human.category, 'انسانی'],
]

export default function ProductShelf({
  products,
  navigate,
  activeCategory,
  setActiveCategory,
  categories,
  compact = false,
}) {
  const selected = activeCategory === categories[0] ? '' : activeCategory
  return (
    <>
      <div className="farm-filters" role="group" aria-label="گروه محصولات">
        {filters.map(([category, label]) => (
          <button
            key={label}
            aria-pressed={selected === category}
            onClick={() => setActiveCategory(category || categories[0])}
          >
            {label}
          </button>
        ))}
      </div>
      {products.length ? (
        <div className="farm-products">
          {(compact ? products.slice(0, 4) : products).map((product) => (
            <ProductCard key={product.id} product={product} navigate={navigate} />
          ))}
        </div>
      ) : (
        <div className="farm-empty" role="status">
          محصولی با این مشخصات پیدا نشد.{' '}
          <a
            href="/contact#contact-form"
            onClick={(event) => navigate(event, '/contact#contact-form')}
          >
            مشاوره با کارشناس
          </a>
        </div>
      )}
    </>
  )
}

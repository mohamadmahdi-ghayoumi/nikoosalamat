import React from 'react'
import ProductShelf from '../../products/components/ProductShelf.jsx'
import useProductFilters from '../../products/hooks/useProductFilters.js'
import { EditableText } from './HomeTextEditor.jsx'
import { SiteText } from '../../site/SiteConfig.jsx'

export default function FeaturedProducts({ products, navigate }) {
  const filters = useProductFilters(products)
  return (
    <section className="farm-block" id="products">
      <h2>
        <EditableText field="featured.title">محصولات</EditableText>
      </h2>
      <ProductShelf {...filters} products={filters.visibleProducts} navigate={navigate} compact />
      <a className="farm-more" href="/products" onClick={(event) => navigate(event, '/products')}>
        <SiteText field="home.featured.action">دیدن همه محصولات</SiteText> ←
      </a>
    </section>
  )
}

import React from 'react'
import Icon from '../../../components/ui/Icon.jsx'
import ProductShelf from '../components/ProductShelf.jsx'
import useProductFilters from '../hooks/useProductFilters.js'

export default function ProductsPage({ products, navigate, group, requestedCategory }) {
  const filters = useProductFilters(products, requestedCategory, group?.category)
  const { query, setQuery, activeCategory, setActiveCategory, categories, visibleProducts } =
    filters
  return (
    <main className="farm-block farm-catalog" id="top">
      <h1>محصولات</h1>
      <div className="farm-toolbar">
        <label>
          <Icon name="search" size={19} />
          <input
            type="search"
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            placeholder="جستجوی محصول"
            aria-label="جستجوی محصول"
          />
        </label>
        <select
          aria-label="دسته‌بندی محصولات"
          value={activeCategory}
          onChange={(event) => setActiveCategory(event.target.value)}
        >
          {[categories[0], 'دام', ...categories.slice(1)].map((category) => (
            <option key={category}>{category}</option>
          ))}
        </select>
        <span aria-live="polite">
          {new Intl.NumberFormat('fa-IR').format(visibleProducts.length)} محصول
        </span>
      </div>
      <ProductShelf {...filters} products={visibleProducts} navigate={navigate} />
    </main>
  )
}

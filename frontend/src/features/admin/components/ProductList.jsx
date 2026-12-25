import React, { useState } from 'react'
import Icon from '../../../components/ui/Icon.jsx'
import ProductVisual from '../../products/components/ProductVisual.jsx'
import { formatPrice } from '../../../utils/format.js'
import { normalizeProductText, resolveProductCategory } from '../../products/data/productCategories.js'

export default function ProductList({ products, removeProduct, editProduct, busy }) {
  const [query, setQuery] = useState('')
  const [category, setCategory] = useState('')
  const [featured, setFeatured] = useState('')
  const [menu, setMenu] = useState(null)
  const categories = [...new Set(products.map((product) => resolveProductCategory(product.category)))].filter(Boolean)
  const filtered = products.filter((product) =>
    normalizeProductText(`${product.name} ${product.slug}`).toLowerCase().includes(normalizeProductText(query).toLowerCase()) &&
    (!category || category === resolveProductCategory(product.category)) &&
    (!featured || Boolean(product.featured) === (featured === 'yes')),
  )
  return (
    <>
      <div className="admin-surface admin-list-filters">
        <label><Icon name="search" size={20} /><input type="search" value={query} onChange={(event) => setQuery(event.target.value)} aria-label="جست‌وجو در محصولات" placeholder="جست‌وجو در محصولات" /></label>
        <select aria-label="دسته‌بندی" value={category} onChange={(event) => setCategory(event.target.value)}>
          <option value="">همه دسته‌ها</option>
          {categories.map((name) => <option key={name}>{name}</option>)}
        </select>
        <select aria-label="نمایش در صفحه اصلی" value={featured} onChange={(event) => setFeatured(event.target.value)}>
          <option value="">نمایش در خانه</option><option value="yes">محصولات پیشنهادی</option><option value="no">سایر محصولات</option>
        </select>
      </div>
      <div className="admin-surface admin-table-panel">
        {filtered.length ? (
          <table className="admin-product-table" aria-label="فهرست محصولات">
            <thead><tr><th scope="col">محصول</th><th scope="col">دسته‌بندی</th><th scope="col">قیمت (تومان)</th><th scope="col">پیشنهادی</th><th scope="col">عملیات</th></tr></thead>
            <tbody>{filtered.map((product) => (
              <tr key={product.id}>
                <th scope="row"><div className="admin-table-product">
                  {product.image_url ? <ProductVisual product={product} /> : <span className="admin-product-placeholder"><Icon name="bag" size={22} /></span>}
                  <strong>{product.name}</strong>
                </div></th>
                <td>{resolveProductCategory(product.category)}</td>
                <td>{formatPrice(product.price)}<small className="admin-mobile-price"> تومان</small></td>
                <td className="admin-featured-cell"><span className={product.featured ? 'selected' : ''} aria-label={product.featured ? 'پیشنهادی' : 'عادی'}>{product.featured ? '★' : '☆'}</span></td>
                <td>
                  <div className="admin-table-actions">
                    <button disabled={busy} onClick={() => editProduct(product)}><Icon name="edit" size={17} /> ویرایش</button>
                    <div className="admin-row-menu" onBlur={(event) => { if (!event.currentTarget.contains(event.relatedTarget)) setMenu(null) }}
                      onKeyDown={(event) => { if (event.key === 'Escape') { event.currentTarget.querySelector('button').focus(); setMenu(null) } }}>
                      <button disabled={busy} aria-label={`عملیات ${product.name}`} aria-expanded={menu === product.id}
                        onClick={() => setMenu(menu === product.id ? null : product.id)}>⋯</button>
                      {menu === product.id && <div className="admin-row-popup">
                        <button onClick={() => editProduct(product, 'catalog')}>ویرایش کاتالوگ</button>
                        <button onClick={() => editProduct(product, 'gallery')}>ویرایش گالری</button>
                        <button className="danger" onClick={() => { setMenu(null); removeProduct(product) }}>حذف محصول</button>
                      </div>}
                    </div>
                  </div>
                </td>
              </tr>
            ))}</tbody>
          </table>
        ) : <p className="admin-empty" role="status">{products.length ? 'محصولی با این فیلترها پیدا نشد.' : 'هنوز محصولی ثبت نشده است.'}</p>}
      </div>
    </>
  )
}

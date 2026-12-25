import React, { useState } from 'react'
import Icon from '../../../components/ui/Icon.jsx'
import CatalogEditor from './CatalogEditor.jsx'
import ProductForm from './ProductForm.jsx'
import ProductList from './ProductList.jsx'

const editorTabs = [['details', 'مشخصات محصول'], ['catalog', 'کاتالوگ'], ['gallery', 'گالری تصاویر']]

export default function ProductsManager({ manager, startCreating, dirty, setDirty }) {
  const [panel, setPanel] = useState(startCreating ? 'details' : null)
  const product = manager.editingProduct
  const canLeave = () => !dirty || window.confirm('تغییرات ذخیره نشده‌اند. از ویرایش خارج می‌شوید؟')
  const open = (next, tab = 'details') => {
    manager.setEditingProduct(next)
    setPanel(tab)
  }
  const close = () => {
    setDirty(false)
    open(null, null)
  }
  const save = async (event) => {
    const saved = await (panel === 'details' ? manager.createProduct(event) : manager.saveCatalog(event, product))
    if (saved) close()
  }
  const switchPanel = (next) => {
    if (next === panel || manager.busy) return
    if ((next === 'details' || panel === 'details') && !canLeave()) return
    if (next === 'details' || panel === 'details') setDirty(false)
    setPanel(next)
  }
  if (!panel) return (
    <>
      <div className="admin-title-row">
        <div><h1>محصولات</h1><p>{new Intl.NumberFormat('fa-IR').format(manager.products.length)} محصول</p></div>
        <button className="button primary" onClick={() => open(null)}><Icon name="plus" size={20} /> افزودن محصول</button>
      </div>
      <ProductList products={manager.products} busy={manager.busy} editProduct={open} removeProduct={manager.removeProduct} />
    </>
  )
  return (
    <section className="admin-product-editor" onChange={() => setDirty(true)}>
      <div className="admin-title-row">
        <div className="admin-editor-title">
          <button type="button" className="admin-icon-button" aria-label="بازگشت به محصولات" disabled={manager.busy} onClick={() => canLeave() && close()}><Icon name="arrow" /></button>
          <div><h1>{product ? 'ویرایش محصول' : 'افزودن محصول'}</h1>{product && <p>{product.name}</p>}</div>
        </div>
        <div className="admin-editor-actions">
          <button type="button" className="button outline" disabled={manager.busy} onClick={() => canLeave() && close()}>انصراف</button>
          <button type="submit" form="admin-product-editor-form" className="button primary" disabled={manager.busy}>
            {manager.busy ? 'در حال ذخیره…' : product ? 'ذخیره تغییرات' : 'ثبت محصول'}
          </button>
        </div>
      </div>
      {product && <nav className="admin-editor-tabs" aria-label="بخش‌های محصول">
        {editorTabs.map(([id, label]) => <button key={id} type="button" aria-current={panel === id ? 'page' : undefined}
          disabled={manager.busy} onClick={() => switchPanel(id)}>{label}</button>)}
      </nav>}
      {panel === 'details' ? <ProductForm busy={manager.busy} createProduct={save} product={product} />
        : <CatalogEditor product={product} busy={manager.busy} onSave={save} panel={panel} />}
    </section>
  )
}

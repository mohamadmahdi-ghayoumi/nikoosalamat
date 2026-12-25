import React from 'react'
import Icon from '../../../components/ui/Icon.jsx'

export default function AdminHeader({ admin, title, menuOpen, toggleMenu }) {
  return (
    <header className="admin-workbar">
      <button className="admin-menu-toggle" type="button" aria-label="منوی مدیریت"
        aria-expanded={menuOpen} aria-controls="admin-sidebar" onClick={toggleMenu}>
        <Icon name={menuOpen ? 'close' : 'menu'} />
      </button>
      <div className="admin-breadcrumb"><span>مدیریت سایت</span><span aria-hidden="true">/</span>{title}</div>
      <div className="admin-workbar-actions">
        <a href="/" target="_blank" rel="noopener"><Icon name="external" size={17} /> مشاهده سایت</a>
        <span className="admin-account"><Icon name="user" size={20} /><bdi>{admin.username}</bdi></span>
      </div>
    </header>
  )
}

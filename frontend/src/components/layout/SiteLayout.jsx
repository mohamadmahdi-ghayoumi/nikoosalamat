import React from 'react'
import Icon from '../ui/Icon.jsx'
import Header from './Header.jsx'
import Footer from './Footer.jsx'
import SocialLinks from './SocialLinks.jsx'
import Toast from '../ui/Toast.jsx'
import { ADMIN_PATH } from '../../app/adminRoute.js'
import SupportChat from '../../features/support/SupportChat.jsx'

export default function SiteLayout({ currentPath, navigate, cartCount, notice, children }) {
  const isAdmin = currentPath === ADMIN_PATH
  return (
    <div className={`site-shell${isAdmin ? '' : ' site-customized'}`}>
      {!isAdmin && <Header currentPath={currentPath} navigate={navigate} cartCount={cartCount} />}
      {children}
      {!isAdmin && <SocialLinks placement="dock" />}
      {!isAdmin && <SupportChat />}
      {!isAdmin && <Footer navigate={navigate} />}
      {!isAdmin && (
        <nav className="mobile-destinations" aria-label="دسترسی سریع">
          {[
            ['/', 'home', 'خانه'],
            ['/products', 'bag', 'محصولات'],
            ['/solutions', 'grid', 'راهکارها'],
            ['/contact', 'phone', 'تماس'],
          ].map(([path, icon, label]) => (
            <a
              key={path}
              href={path}
              aria-current={
                currentPath === path || currentPath.startsWith(path + '/') ? 'page' : undefined
              }
              onClick={(event) => navigate(event, path)}
            >
              <Icon name={icon} />
              {label}
            </a>
          ))}
        </nav>
      )}
      <Toast message={notice} />
    </div>
  )
}

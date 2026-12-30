<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:sfs="http://schema.slothsoft.net/farah/sitemap" xmlns:sfr="http://schema.slothsoft.net/farah/runtime-sitemap" exclude-result-prefixes="sfs sfr sfm"
                xmlns:sfm="http://schema.slothsoft.net/farah/module" xmlns:html="http://www.w3.org/1999/xhtml" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">

    <xsl:variable name="config" select="/*/sfm:document-info[@name='config']/config" />
    <xsl:variable name="farah" select="$config/entry[@key='slothsoft']/entry[@key='farah']" />
    <xsl:variable name="languages" select="$farah/entry[@key='translation']/entry[@key='supportedLanguages']/item" />

    <xsl:template match="/*">
        <xsl:processing-instruction name="xml-stylesheet">
            <xsl:text>href="/slothsoft@farah/sitemap-generator/prettify" type="application/xslt+xml"</xsl:text>
        </xsl:processing-instruction>

        <urlset>
            <xsl:apply-templates select=".//sfs:domain | .//sfr:domain" />
        </urlset>
    </xsl:template>

    <xsl:template match="sfs:domain | sfs:page | sfr:domain | sfr:page">
        <xsl:param name="priority" select="1.0" />
        <xsl:variable name="childPages" select="sfs:page[@status-active][@status-public] | sfr:page[@status-active][@status-public]" />
        <xsl:variable name="url" select="@url" />

        <xsl:if test="@ref and string-length(@url) &gt; 0">
            <url>
                <loc>
                    <xsl:value-of select="@url" />
                </loc>
                <xsl:if test="count($languages) &gt; 1">
                    <html:link rel="alternate" href="{$url}" hreflang="x-default" />
                    <xsl:for-each select="$languages">
                        <html:link rel="alternate" href="{$url}?lang={.}" hreflang="{.}" />
                    </xsl:for-each>
                </xsl:if>
                <priority>
                    <xsl:value-of select="format-number($priority, '0.00')" />
                </priority>
            </url>
        </xsl:if>
        <xsl:apply-templates select="$childPages">
            <xsl:with-param name="priority" select="$priority * 0.75" />
        </xsl:apply-templates>
    </xsl:template>
</xsl:stylesheet>

<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
    xmlns:marc="http://www.loc.gov/MARC21/slim"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform">

    <!-- Local utilities required by marc2Mods.xsl. Keeping them beside the
         main stylesheet makes MARC conversion independent of remote servers. -->
    <xsl:template name="subfieldSelect">
        <xsl:param name="codes"/>
        <xsl:param name="delimeter"><xsl:text> </xsl:text></xsl:param>
        <xsl:variable name="value">
            <xsl:for-each select="marc:subfield[contains($codes, @code)]">
                <xsl:value-of select="text()"/>
                <xsl:value-of select="$delimeter"/>
            </xsl:for-each>
        </xsl:variable>
        <xsl:value-of select="substring($value, 1, string-length($value) - string-length($delimeter))"/>
    </xsl:template>

    <xsl:template name="chopPunctuation">
        <xsl:param name="chopString"/>
        <xsl:param name="punctuation"><xsl:text>.:,;/ </xsl:text></xsl:param>
        <xsl:variable name="length" select="string-length($chopString)"/>
        <xsl:choose>
            <xsl:when test="$length = 0"/>
            <xsl:when test="contains($punctuation, substring($chopString, $length, 1))">
                <xsl:call-template name="chopPunctuation">
                    <xsl:with-param name="chopString" select="substring($chopString, 1, $length - 1)"/>
                    <xsl:with-param name="punctuation" select="$punctuation"/>
                </xsl:call-template>
            </xsl:when>
            <xsl:otherwise><xsl:value-of select="$chopString"/></xsl:otherwise>
        </xsl:choose>
    </xsl:template>

    <xsl:template name="chopPunctuationFront">
        <xsl:param name="chopString"/>
        <xsl:variable name="length" select="string-length($chopString)"/>
        <xsl:choose>
            <xsl:when test="$length = 0"/>
            <xsl:when test="contains('.:,;/[ ', substring($chopString, 1, 1))">
                <xsl:call-template name="chopPunctuationFront">
                    <xsl:with-param name="chopString" select="substring($chopString, 2, $length - 1)"/>
                </xsl:call-template>
            </xsl:when>
            <xsl:otherwise><xsl:value-of select="$chopString"/></xsl:otherwise>
        </xsl:choose>
    </xsl:template>
</xsl:stylesheet>

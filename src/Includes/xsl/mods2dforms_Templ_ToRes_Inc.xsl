<xsl:stylesheet version="1.0" xmlns:xlink="http://www.w3.org/1999/xlink" xmlns:mods="http://www.loc.gov/mods/v3" xmlns:xsl="http://www.w3.org/1999/XSL/Transform" exclude-result-prefixes="mods xlink">
	<xsl:output method="text" indent="yes"/>
	<xsl:strip-space elements="*"/>


	<xsl:template match="mods:typeOfResource">

		<xsl:if test="$output != 'CSV'">

			<xsl:choose>
				<xsl:when test="$output = 'RIS'">
					<xsl:choose>
						<xsl:when test=". != 'text'">
							<xsl:choose>
								<xsl:when test=". = 'notated music'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test=". = 'mixed material'">
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:when>
								<xsl:when test=". = 'moving image'">
									<xsl:value-of select="concat($ty, 'MPCT')"/>
								</xsl:when>
								<xsl:when test=". = 'software, multimedia'">
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>

						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'composition'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'musical composition'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'opera'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound recording'">
									<xsl:value-of select="concat($ty, 'MUSIK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'motion picture'">
									<xsl:value-of select="concat($ty, 'MPCT')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'filmstrip'">
									<xsl:value-of select="concat($ty, 'ADVS')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'dance'">
									<xsl:value-of select="concat($ty, 'ART')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book whole'">
									<xsl:value-of select="concat($ty, 'BOOK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'tekst'">
									<xsl:value-of select="concat($ty, 'BOOK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book chapter'">
									<xsl:value-of select="concat($ty, 'CHAP')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'article'">
									<xsl:value-of select="concat($ty, 'JOUR')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'magazine article'">
									<xsl:value-of select="concat($ty, 'MGZN')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'newspaper'">
									<xsl:value-of select="concat($ty, 'NEWS')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'comic'">
									<xsl:value-of select="concat($ty, 'BOOK')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'manuscript'">
									<xsl:value-of select="concat($ty, 'MANSCPT')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'magazine article'">
									<xsl:value-of select="concat($ty, ., 'MGZN')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'theater'">
									<xsl:value-of select="concat($ty, ., 'ART')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="$output = 'ENW'">
					<xsl:choose>
						<xsl:when test=". != 'text'">
							<xsl:choose>
								<xsl:when test=". = 'notated music'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test=". = 'mixed material'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test=". = 'moving image'">
									<xsl:value-of select="concat($ty, 'Film or Broadcast')"/>
								</xsl:when>
								<xsl:when test=". = 'software, multimedia'">
									<xsl:value-of select="concat($ty, 'Computer Program')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'composition'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'musical composition'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'opera'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound recording'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'motion picture'">
									<xsl:value-of select="concat($ty, 'Film or Broadcast')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'filmstrip'">
									<xsl:value-of select="concat($ty, 'Film or Broadcast')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'dance'">
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book whole'">
									<xsl:value-of select="concat($ty, 'Book')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'tekst'">
									<xsl:value-of select="concat($ty, 'Book')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book chapter'">
									<xsl:value-of select="concat($ty, 'Book Section')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'article'">
									<xsl:value-of select="concat($ty, 'Journal Article')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'newspaper'">
									<xsl:value-of select="concat($ty, 'Journal Article')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'comic'">
									<xsl:value-of select="concat($ty, 'Book')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'manuscript'">
									<xsl:value-of select="concat($ty, 'Manuscript')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'theater'">
									<xsl:value-of select="concat($ty, ., 'Generic')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'Generic')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="$output = 'ISI'">
					<xsl:choose>
						<xsl:when test=". != 'text'">
							<xsl:choose>
								<xsl:when test=". = 'notated music'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test=". = 'mixed material'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test=". = 'moving image'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test=". = 'software, multimedia'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'composition'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'musical composition'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'opera'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound recording'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'motion picture'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'filmstrip'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'dance'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book whole'">
									<xsl:value-of select="concat($ty, 'B')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'tekst'">
									<xsl:value-of select="concat($ty, 'B')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book chapter'">
									<xsl:value-of select="concat($ty, 'B')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'article'">
									<xsl:value-of select="concat($ty, 'J')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'newspaper'">
									<xsl:value-of select="concat($ty, 'J')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'comic'">
									<xsl:value-of select="concat($ty, 'B')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'manuscript'">
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'theater'">
									<xsl:value-of select="concat($ty, ., 'Unknown')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'Unknown')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="$output = 'BTX'">

					<xsl:choose>
						<xsl:when test=". != 'text'">
							<xsl:choose>
								<xsl:when test=". = 'notated music'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test=". = 'mixed material'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test=". = 'moving image'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test=". = 'software, multimedia'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'composition'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'musical composition'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'opera'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound recording'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'motion picture'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'filmstrip'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'dance'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book'">
									<xsl:value-of select="concat($ty, 'book', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'tekst'">
									<xsl:value-of select="concat($ty, 'book', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book chapter'">
									<xsl:value-of select="concat($ty, 'inbook', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'article'">
									<xsl:value-of select="concat($ty, 'article', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'newspaper'">
									<xsl:value-of select="concat($ty, 'article', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'comic'">
									<xsl:value-of select="concat($ty, 'book', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'manuscript'">
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'theater'">
									<xsl:value-of select="concat($ty, ., 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:value-of select="concat($ty, 'misc', '{', ../@ID, ',&#xa;')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
				<xsl:when test="$output = 'YARM'">
					<xsl:choose>
							<xsl:when test="../mods:typeOfResource != 'text' and . != ''">
							<xsl:choose>
								<xsl:when test=". = 'notated music'">
									<xsl:value-of select="concat($ty, 'composition')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording'">
									<xsl:value-of select="concat($ty, 'musical')"/>
								</xsl:when>
								<xsl:when test=". = 'mixed material'">
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:when>
								<xsl:when test=". = 'sound recording-nonmusical'">
									<xsl:value-of select="concat($ty, 'audio book')"/>
								</xsl:when>
								<xsl:when test=". = 'moving image'">
									<xsl:value-of select="concat($ty, 'movie')"/>
								</xsl:when>
								<xsl:when test=". = 'software, multimedia'">
									<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:when>
								<xsl:otherwise>
										<xsl:value-of select="concat($ty, 'GEN')"/>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:when>
						<xsl:otherwise>
							<xsl:choose>
								<xsl:when test="../mods:genre[@authority = 'rdacontent'] = 'Text' or ../mods:genre[@authority = 'rdacontent'] = 'text'">
									<xsl:value-of select="concat($ty, 'book whole')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound'">
									<xsl:value-of select="concat($ty, 'audio book')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'composition'">
									<xsl:value-of select="concat($ty, 'composition')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'musical composition'">
									<xsl:value-of select="concat($ty, 'musical')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'opera'">
									<xsl:value-of select="concat($ty, 'opera')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'sound recording'">
									<xsl:value-of select="concat($ty, 'radio')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'motion picture'">
									<xsl:value-of select="concat($ty, 'movie')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'filmstrip'">
									<xsl:value-of select="concat($ty, 'television')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'dance'">
									<xsl:value-of select="concat($ty, 'dance')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book'">
									<xsl:value-of select="concat($ty, 'book whole')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book whole'">
									<xsl:value-of select="concat($ty, 'book whole')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'book chapter'">
									<xsl:value-of select="concat($ty, 'book chapter')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'article'">
									<xsl:value-of select="concat($ty, 'Journal Article')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'magazine article'">
									<xsl:value-of select="concat($ty, 'magazine article')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'newspaper'">
									<xsl:value-of select="concat($ty, 'newspaper article')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'comic'">
									<xsl:value-of select="concat($ty, 'comic')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'manuscript'">
									<xsl:value-of select="concat($ty, 'manuscript')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@type = 'YARM'] = 'theater'">
									<xsl:value-of select="concat($ty, ., 'theater')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@authority = 'rdacontent'] = 'gesprochenes Wort'">
									<xsl:value-of select="concat($ty, 'audio book')"/>
								</xsl:when>
								<xsl:when test="../mods:genre[@authority = 'marcgt'] = 'catalog'
									or ../mods:genre[@authority = 'marcgt'] = 'encyclopedia'">
									<xsl:value-of select="concat($ty, 'book whole')"/>
								</xsl:when>
								<xsl:otherwise>
									<xsl:choose>
										<xsl:when test=". = 'text' or test=. = 'Text'">
											<xsl:value-of select="concat($ty, 'book whole')"/>
										</xsl:when>
										<xsl:otherwise>
											<xsl:value-of select="concat($ty, 'miscellaneous')"/>
										</xsl:otherwise>
									</xsl:choose>
								</xsl:otherwise>
							</xsl:choose>
						</xsl:otherwise>
					</xsl:choose>
				</xsl:when>
			</xsl:choose>
		</xsl:if>

		<xsl:if test="$output != 'CSV'">
			<xsl:choose>
				<xsl:when test="$output != 'BTX' and $ty != '@'">
					<xsl:value-of select="$end"/>
				</xsl:when>
				<xsl:otherwise>
					<xsl:value-of select="''"/>
				</xsl:otherwise>
			</xsl:choose>
		</xsl:if>
	</xsl:template>

</xsl:stylesheet>

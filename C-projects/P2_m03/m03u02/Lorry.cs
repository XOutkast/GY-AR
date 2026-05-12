namespace m03u02;

// Klassen Lorrt - ärv från Vehicle
public class Lorry : Vehicle
{
    // Privat medlem-variabl för maxlast
    private int load;

    // Basklass konstruktor
    public Lorry() : base()
    {
    }

    // Konstruktor för alla värden
    public Lorry(string regNr, string make, string model, int year, bool forSale, int load) : base(regNr, make, model,
        year, forSale)
    {
        Load = load; // max last
    }

    // Properties - för att lösa och ändra maxlast
    public int Load
    {
        get { return load; }
        set { load = value; }
    }

    // ToStringList()
    // Formaterad sträng för listutskriften - lastbilens info
    public override string ToStringList()
    {
        // till salu?
        string fs;
        if (this.ForSale)
        {
            fs = "\t\tJA";
        }
        else
        {
            fs = "\t\tNEJ";
        }

        return string.Format("\t{0}\t{1}\t{2}\t[{3}] {4}\tMaxlast: {5}kg.", this.RegNr, this.Make, this.Model,
            this.YearToString(), fs, this.Load);
    }

    // ToString()
    // Utskrift för lastbilsobjekt
    public new string ToString()
    {
        var s = base.ToString(); // Hämta basklassens info
        s += string.Format("\nMaxlast: {0}kg.", this.Load); // lägg till maxlast
        return s;
    }
}
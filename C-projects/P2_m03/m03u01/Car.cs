namespace m03u01;

public class Car : Vehicle
{
    public Car()
        : base()
    {
    }

    // Konstruktor med fem inmatade värden som anropar basklassens konstruktor
    public Car(string regNr, string make, string model, int year, bool forSale)
        : base(regNr, make, model, year, forSale)
    {
    }

    // ToStringList()
    // Metod som förbereder utskrift av bilinformation i listform
    // Inparameter: (inga inparametrar)
    // Returvärde: Den formaterade strängen
    public override string ToStringList()
    {
        var s = string.Format(
            "\t{0}\t{1}\t{2}\t[{3}]",
            this.RegNr,
            this.Make,
            this.Model,
            this.YearToString()
        );

        if (this.ForSale)
        {
            s += "\t\tJA";
        }
        else
        {
            s += "\t\tNEJ";
        }

        return s;
    }
}